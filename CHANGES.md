# Changelog

Changes for each version along with any requirements to update from the previous version will be listed below.

## Minor Version Ensign – 4 – 0 Update

### Framework

* Updated to Project Overhaul version Brick - 1 - 0

### Alliance Participation

* Added `Account Mode`, which bases stats off of User Accounts rather than Characters.
* Replaced the `Update All Corporations` button with `Toggle New Corp Login`. Full updates can take a significant amount of time to run, and `UpdateCorpTrackers.php` is a better way to trigger them.

### Corporation Tracker

* While using a `Neucore` Auth Type, Corporation Tracking now links characters with their Neucore accounts as part of the normal tracking process.

### Database

* Mostly from a previous Project Overhaul update, changed some column types and added some indexes to better enforce uniqueness and improve query efficiency.

### Static Data
- Rewrote `groupUpdater.py` and `systemMapper.py` to use the SDE.
- The `geographicInformationV#.json` file has been redesigned using SDE data.

### Bugfixes

* Fixed an inconsistency in the `ENV_OVERSEER_EVE_CLIENT_CONTACT_INFO` environment variable.
* ESI Caches now use `REPLACE INTO ...` to avoid race conditions.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Execute the following SQL Commands:
  * > ALTER TABLE entitytypeaccess DROP FOREIGN KEY entitytypeaccess_ibfk_1;
  * > ALTER TABLE entitytypeaccess MODIFY roletype ENUM('Character', 'Corporation', 'Alliance', 'Neucore');
  * > ALTER TABLE access MODIFY type ENUM('Character', 'Corporation', 'Alliance', 'Neucore');
  * > ALTER TABLE entitytypeaccess ADD CONSTRAINT entity_type_access_fk_access FOREIGN KEY (roletype, roleid) REFERENCES access(type, id) ON DELETE CASCADE;
  * > ALTER TABLE logins MODIFY type VARCHAR(64);
  * > ALTER TABLE logins MODIFY state VARCHAR(32);
  * > ALTER TABLE logins ADD PRIMARY KEY (state);
  * > ALTER TABLE sessions MODIFY id VARCHAR(128);
  * > ALTER TABLE sessions MODIFY csrftoken VARCHAR(32);
  * > ALTER TABLE sessions ADD PRIMARY KEY (id);
  * > ALTER TABLE refreshtokens MODIFY type VARCHAR(64);
  * > ALTER TABLE refreshtokens ADD CONSTRAINT refresh_tokens_pk PRIMARY KEY (type, characterid);
  * > ALTER TABLE esicache MODIFY endpoint VARCHAR(128);
  * > ALTER TABLE esicache MODIFY hash VARCHAR(64);
  * > ALTER TABLE esicache ADD CONSTRAINT esi_cache_pk PRIMARY KEY (endpoint, hash);
  * > ALTER TABLE userlinks ADD INDEX user_links_account_type (accounttype);
  * > ALTER TABLE userlinks ADD INDEX user_links_account_id (accountid);
4. Connect to the Web App.
5. Restart operation of the Fleet Checker.

## Minor Version Ensign – 3 – 0 Update

### Framework

* Updated to Project Overhaul version Brick - 0 - 0

### Fleet Tracking

* Added a countdown since last snapshot to the live view.

### Bugfixes

* Fixed a bug where a fleet would be marked as `Active` before any data would available.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Patch Version Ensign – 2 – 4 Update

### Fleet Stats

* Fixed a bug where fleet statistics and the fleet list member counts would only include members with the same account type as the Fleet Commander.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Patch Version Ensign – 2 – 3 Update

### Alliance Participation

* Added a script to update all Corporation Trackers.
* Bulk Corporation Tracker updates no longer delete corporations.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Patch Version Ensign – 2 – 2 Update

### Alliance Participation

* Added an `Update All Corporations` button.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Patch Version Ensign – 2 – 1 Update

### Player Participation

* Fleet List now adheres to Recency Boundaries.
* Fixed a bug that caused the Fleet List to only display one line per fleet.

### ESI

* Changed versioning scheme to the new X-Compatibility-Date.
* Fixed deprecated implicitly nullable argument in Ridley\Objects\ESI\Base.

### User Input Exceptions
* Fixed deprecated implicitly nullable argument in Ridley\Core\Exceptions\UserInputException.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Minor Version Ensign – 2 – 0 Update

### Player Participation

* Added an account details modal, displaying known characters and a list of recent fleets. 

### Fleet Stats

* Added a dedicated role for deleting fleets.

### Optimization

* Moved Corporation Tracking operations to a dedicated class.
* Moved some logic determining Participation data access to a dedicated class.
* Moved some logic determining Fleet Type access to a dedicated class.

### Bug Fixes

* Fixed an issue where the alliance selector in Player / Alliance Population would fail to populate.
* Corporation Trackers are no longer removed after Names Call Failures.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Minor Version Ensign – 1 – 0 Update

### Fleet Stats

* Added a member details modal with:
    * A timeline of Position in Fleet, Ships Used, and Systems Visited
    * An Event Log of the aforementioned

### Bug Fixes

* Fixed an asynchronous issue with tracking multiple shared fleets.
* Fixed an issue where the tracking page would fail to track a fleet with the status "Starting". 

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.

## Patch Version Ensign – 0 – 1 Update

### Tracking

* The Share Fleet checkbox is now checked by default.
* Better feedback is given when a fleet can't be tracked.
* Better feedback is given when a fleet has ceased tracking.

### Bug Fixes

* The Alliance Participation page now shows correct member counts.
* Fixed Login Links on the Player and Alliance Participation Pages.
* Made changes to the tracking interface to prevent API call spam.
* Fleets now must have a name to be tracked.

### UPDATE INSTRUCTIONS (From Version Ensign – 0 – *)

1. Pause operation of the Fleet Checker.
2. Sync up files with the repository.
3. Restart operation of the Fleet Checker.