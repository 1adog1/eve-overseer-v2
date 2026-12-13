<?php

    namespace Ridley\Objects\CorporationTracking;

    use Ridley\Core\Exceptions\ESIException;

    class Handler {

        function __construct(
            private $databaseConnection,
            private $configVariables,
            private $versionVariables,
            private $logger,
            private $authorizationControl
        ) {}

        public function deleteTrackingData($corporationID) {

            $corpMemberCleanup = $this->databaseConnection->prepare("DELETE FROM corpmembers WHERE corporationid=:corporationid");
            $corpMemberCleanup->bindParam(":corporationid", $corporationID);
            $corpMemberCleanup->execute();

            $corpTrackerCleanup = $this->databaseConnection->prepare("DELETE FROM corptrackers WHERE corporationid=:corporationid");
            $corpTrackerCleanup->bindParam(":corporationid", $corporationID);
            $corpTrackerCleanup->execute();

        }

        public function updateAllCorps($fromScript = false) {

            $updateQuery = $this->databaseConnection->prepare("SELECT characterid, corporationid, allianceid, recheck FROM corptrackers");
            $updateQuery->execute();

            while ($corpData = $updateQuery->fetch(\PDO::FETCH_ASSOC)) {

                if ($corpData["recheck"] <= time()) {
                    $this->updateTracking($corpData["characterid"], $corpData["corporationid"], $corpData["allianceid"], false, $fromScript);
                }

            }

        }

        public function updateTracking($characterID, $corporationID, $allianceID, $logFailuresAsRemoval = true, $fromScript = false, $initial = false) {

            $logEntryType = ($logFailuresAsRemoval) ? "Removed Corp Tracker" : "Corp Tracker Failure";
            $logEntryPage = ($fromScript) ? "" : null;
            $logEntryActor = ($fromScript) ? "[Update Script]" : null;

            try {

                $accessToken = $this->authorizationControl->getAccessToken("Corp_Tracking", $characterID);

            }
            catch (\Exception $exception) {

                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nReason: Token Went Invalid");
                $this->logger->make_log_entry(logType: $logEntryType, logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
                return false;

            }

            $authenticatedESIHandler = new \Ridley\Objects\ESI\Handler($this->databaseConnection, $this->versionVariables, $accessToken);
            $currentCorporation = null;
            $currentAlliance = null;
            $idsToCheck = [];
            $recheckTime = time() + 86400;

            $affiliationsCall = $authenticatedESIHandler->call(method: "POST", endpoint: "/characters/affiliation", body: [$characterID], retries: 1);
            if ($affiliationsCall["Success"]) {
                                
                foreach ($affiliationsCall["Data"] as $eachCharacter) {

                    $currentCorporation = (int)$eachCharacter["corporation_id"];
                    $idsToCheck[] = (int)$eachCharacter["corporation_id"];
                    if (isset($eachCharacter["alliance_id"])) {
                        $currentAlliance = (int)$eachCharacter["alliance_id"];
                        $idsToCheck[] = (int)$eachCharacter["alliance_id"];
                    }

                }
                
            }
            else {

                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nReason: Affiliation Call Failed");
                $this->logger->make_log_entry(logType: $logEntryType, logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
                return false;
                                
            }

            if (is_null($currentCorporation) or $currentCorporation != $corporationID or ($currentCorporation >= 1000000 and $currentCorporation <= 2000000)) {

                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nReason: Character No Longer In Target Corporation");
                $this->logger->make_log_entry(logType: $logEntryType, logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
                return false;

            }

            $memberList = [];

            $membersCall = $authenticatedESIHandler->call(method: "GET", endpoint: "/corporations/{corporation_id}/members", corporation_id: $corporationID, retries: 1);
            if ($membersCall["Success"] and !empty($membersCall["Data"])) {
                $memberList = $membersCall["Data"];
            }
            else {

                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nReason: Members Call Failure");
                $this->logger->make_log_entry(logType: $logEntryType, logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
                return false;
                                
            }

            $currentCorporationName = null;
            $currentAllianceName = null;
            $idsToCheck = array_merge($idsToCheck, $memberList);
            $memberData = [];

            foreach (array_chunk($idsToCheck, 995) as $subLists) {

                $namesCall = $authenticatedESIHandler->call(method: "POST", endpoint: "/universe/names", body: $subLists, retries: 1);
    
                if ($namesCall["Success"]) {
    
                    foreach ($namesCall["Data"] as $each) {
    
                        if ($each["category"] === "character" and in_array($each["id"], $memberList)) {
    
                            $memberData[] = [
                                "ID" => $each["id"],
                                "Name" => $each["name"]
                            ];
    
                        }
                        elseif ($each["category"] === "corporation" and $each["id"] == $currentCorporation) {

                            $currentCorporationName = $each["name"];

                        }
                        elseif ($each["category"] === "alliance" and $each["id"] == $currentAlliance) {

                            $currentAllianceName = $each["name"];
                            
                        }

                    }
    
                }
                else {
    
                    $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nReason: Names Call Failure");
                    $this->logger->make_log_entry(logType: "Corp Tracker Failure", logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
                    return true;
    
                }

            }

            $updateTracker = $this->databaseConnection->prepare("UPDATE corptrackers SET recheck=:recheck, allianceid=:allianceid, corporationname=:corporationname, alliancename=:alliancename WHERE corporationid=:corporationid");
            $updateTracker->bindParam(":recheck", $recheckTime);
            $updateTracker->bindParam(":allianceid", $currentAlliance);
            $updateTracker->bindParam(":corporationname", $currentCorporationName);
            $updateTracker->bindParam(":alliancename", $currentAllianceName);
            $updateTracker->bindParam(":corporationid", $corporationID);
            $updateTracker->execute();

            $corpMemberCleanup = $this->databaseConnection->prepare("DELETE FROM corpmembers WHERE corporationid=:corporationid");
            $corpMemberCleanup->bindParam(":corporationid", $corporationID);
            $corpMemberCleanup->execute();

            $entries = [];
            $massInsertStatement = "REPLACE INTO corpmembers (characterid, charactername, corporationid) VALUES ";

            foreach (range(1 , count($memberData)) as $eachNum) {
                $entries[] = "(:characterid_$eachNum, :charactername_$eachNum, :corporationid_$eachNum)";
            }

            $massInsertStatement .= implode(",", $entries);
            $insertMembers = $this->databaseConnection->prepare($massInsertStatement);

            $eachNum = 1;
            foreach ($memberData as $eachData) {

                $insertMembers->bindValue((":characterid_" . $eachNum), $eachData["ID"]);
                $insertMembers->bindValue((":charactername_" . $eachNum), $eachData["Name"]);
                $insertMembers->bindValue((":corporationid_" . $eachNum), $corporationID);

                $eachNum++;

            }

            $insertMembers->execute();

            if (!$this->updateAccounts($corporationID, $memberData)) {
                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nReason: Account Update Failure");
                $this->logger->make_log_entry(logType: $logEntryType, logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
                return false;
            }

            if ($initial) {
                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nMembers: " . count($entries));
                $this->logger->make_log_entry(logType: "Added Corp Tracker", logPage: "Authorization Handler", logActor: null, logDetails: $logString);
            }
            else {
                $logString = ("Corporation ID: " . $corporationID . " \nCharacter ID: " . $characterID . " \nMembers: " . count($entries));
                $this->logger->make_log_entry(logType: "Updated Corp Members", logPage: $logEntryPage, logActor: $logEntryActor, logDetails: $logString);
            }

            return true;

        }

        public function updateAccounts($corporationID, $memberData) {

            // Covert to an ID => Name associative array
            $workingData = array_combine(
                array_map(fn($member) => $member["ID"], $memberData), 
                array_map(fn($member) => $member["Name"], $memberData)
            );

            if ($this->configVariables["Auth Type"] == "Neucore") {

                // Get Core Accounts

                $knownAccounts = [];
                $userLinks = [];

                $neucoreToken = base64_encode($this->configVariables["NeuCore ID"] . ":" . $this->configVariables["NeuCore Secret"]);
                $playersRequestURL = $this->configVariables["NeuCore URL"] . "api/app/v1/players";

                foreach (array_chunk(array_keys($workingData), 500) as $eachChunk) {

                    $playersRequestOptions = [
                        "http" => [
                            "ignore_errors" => true, 
                            "method" => "POST", 
                            "header" => ["Content-Type:application/json", "Authorization: Bearer " . $neucoreToken],
                            "content" => json_encode($eachChunk)
                        ]
                    ];
                    $playersRequestContext = stream_context_create($playersRequestOptions);

                    $playersResponse = file_get_contents($playersRequestURL, false, $playersRequestContext);

                    $playersStatus = $http_response_header[0];

                    if (str_contains($playersStatus, "200")) {

                        $playersResponseData = json_decode($playersResponse, true);

                        foreach ($playersResponseData as $eachCharacter) {

                            $knownAccounts[$eachCharacter["id"]] = [
                                "ID" => $eachCharacter["id"],
                                "Name" => $eachCharacter["name"]
                            ];
                            $userLinks[$eachCharacter["characterId"]] = $eachCharacter["id"];

                        }

                        break;

                    }
                    else {

                        return false;

                    }

                }

                if (!empty($userLinks)) {

                    // Insert Core Links
                    $entries = [];
                    $userLinksInsertStatement = "REPLACE INTO userlinks (characterid, accounttype, accountid) VALUES ";

                    foreach (range(1, count($userLinks)) as $eachNum) {
                        $entries[] = "(:characterid_$eachNum, :accounttype_$eachNum, :accountid_$eachNum)";
                    }

                    $userLinksInsertStatement .= implode(",", $entries);
                    $insertUserLinks = $this->databaseConnection->prepare($userLinksInsertStatement);

                    $eachNum = 1;
                    foreach ($userLinks as $eachCharacter => $eachAccount) {

                        $insertUserLinks->bindValue((":characterid_" . $eachNum), $eachCharacter);
                        $insertUserLinks->bindValue((":accounttype_" . $eachNum), "Neucore");
                        $insertUserLinks->bindValue((":accountid_" . $eachNum), $eachAccount);

                        $eachNum++;

                    }

                    $insertUserLinks->execute();

                }

                if (!empty($knownAccounts)) {

                    // Insert User Accounts
                    $entries = [];
                    $userAccountsInsertStatement = "REPLACE INTO useraccounts (accountid, accounttype, accountname) VALUES ";

                    foreach (range(1, count($knownAccounts)) as $eachNum) {
                        $entries[] = "(:accountid_$eachNum, :accounttype_$eachNum, :accountname_$eachNum)";
                    }

                    $userAccountsInsertStatement .= implode(",", $entries);
                    $insertUserAccounts = $this->databaseConnection->prepare($userAccountsInsertStatement);

                    $eachNum = 1;
                    foreach ($knownAccounts as $eachID => $eachAccountData) {

                        $insertUserAccounts->bindValue((":accountid_" . $eachNum), $eachAccountData["ID"]);
                        $insertUserAccounts->bindValue((":accounttype_" . $eachNum), "Neucore");
                        $insertUserAccounts->bindValue((":accountname_" . $eachNum), $eachAccountData["Name"]);

                        $eachNum++;

                    }

                    $insertUserAccounts->execute();

                }

            }

            // Insert Character Accounts

            $insertCharacterAccounts = $this->databaseConnection->prepare("
                INSERT INTO useraccounts (accountid, accounttype, accountname)
                    (
                        SELECT corpmembers.characterid, 'Character', corpmembers.charactername 
                        FROM corpmembers
                        WHERE 
                            corpmembers.corporationid = :corporationid
                            AND corpmembers.characterid NOT IN (
                                SELECT DISTINCT userlinks.characterid FROM userlinks
                            )
                    )
            ");
            $insertCharacterAccounts->bindValue(":corporationid", $corporationID);
            $insertCharacterAccounts->execute();

            $insertCharacterLinks = $this->databaseConnection->prepare("
                INSERT INTO userlinks (characterid, accountid, accounttype)
                    (
                        SELECT corpmembers.characterid, corpmembers.characterid, 'Character' 
                        FROM corpmembers
                        WHERE 
                            corpmembers.corporationid = :corporationid
                            AND corpmembers.characterid NOT IN (
                                SELECT DISTINCT userlinks.characterid FROM userlinks
                            )
                    )
            ");
            $insertCharacterLinks->bindValue(":corporationid", $corporationID);
            $insertCharacterLinks->execute();

            // Accounts Cleanup

            $accountCleanup = $this->databaseConnection->prepare("
                DELETE FROM useraccounts
                WHERE (useraccounts.accountid, useraccounts.accounttype) NOT IN
                    (SELECT DISTINCT userlinks.accountid, userlinks.accounttype FROM userlinks)
            ");
            $accountCleanup->execute();

            return true;

        }

    }
?>
