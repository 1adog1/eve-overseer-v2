import time
import json
import traceback

from datetime import datetime, timezone
from pathlib import Path

import mysql.connector as DatabaseConnector

from OverhaulConfig import Config
import SDE

language = "en"
systems = {}
regions = {}
constellations = {}
stargates = {}

configVariables = Config()

def getTimeMark():

    currentTime = datetime.now(timezone.utc)
    return currentTime.strftime("%d %B, %Y - %H:%M:%S EVE")

def makeLogEntry(passedDatabase, logType, logStatement):

    loggingCursor = passedDatabase.cursor(buffered=True)

    logInsert = "INSERT INTO logs (timestamp, type, actor, details) VALUES (%s, %s, %s, %s)"
    loggingCursor.execute(logInsert, (int(time.time()), logType, "[System Mapper]", logStatement))
    passedDatabase.commit()

    loggingCursor.close()

print("[{Time}] Starting Update...\n".format(Time=getTimeMark()))

sq1Database = DatabaseConnector.connect(
    user=configVariables.database.username,
    password=configVariables.database.password,
    host=configVariables.database.server,
    port=int(configVariables.database.port),
    database=configVariables.database.name
)

try:

    SDEHandler = SDE.Handler(
        sq1Database,
        configVariables.versioning,
        False
    )

    print("[{Time}] Getting Systems...\n".format(Time=getTimeMark()))

    systemsCall = SDEHandler.call(table="mapSolarSystems", extension=".jsonl", retries=1)

    if systemsCall["Success"]:

        for eachSystem in systemsCall["Data"]:

            systems[eachSystem["solarSystemID"]] = eachSystem
            systems[eachSystem["solarSystemID"]]["name"] = systems[eachSystem["solarSystemID"]]["name"][language]

    else:
         
        raise Exception("Failed to get list of systems.")

    # Memory cleanup
    del systemsCall

    print("[{Time}] Getting Regions...\n".format(Time=getTimeMark()))

    regionsCall = SDEHandler.call(table="mapRegions", extension=".jsonl", retries=1)

    if regionsCall["Success"]:

        for eachRegion in regionsCall["Data"]:

            regions[eachRegion["regionID"]] = eachRegion
            regions[eachRegion["regionID"]]["name"] = regions[eachRegion["regionID"]]["name"][language]
            
            if "description" in regions[eachRegion["regionID"]]:
                regions[eachRegion["regionID"]]["description"] = regions[eachRegion["regionID"]]["description"][language]

    else:
         
        raise Exception("Failed to get list of regions.")

    # Memory cleanup
    del regionsCall

    print("[{Time}] Getting Constellations...\n".format(Time=getTimeMark()))

    constellationsCall = SDEHandler.call(table="mapConstellations", extension=".jsonl", retries=1)

    if constellationsCall["Success"]:

        for eachConstellation in constellationsCall["Data"]:

            constellations[eachConstellation["constellationID"]] = eachConstellation
            constellations[eachConstellation["constellationID"]]["name"] = constellations[eachConstellation["constellationID"]]["name"][language]

    else:
         
        raise Exception("Failed to get list of constellations.")

    # Memory cleanup
    del constellationsCall

    print("[{Time}] Getting Stargates...\n".format(Time=getTimeMark()))

    stargatesCall = SDEHandler.call(table="mapStargates", extension=".jsonl", retries=1)

    if stargatesCall["Success"]:

        for eachStargate in stargatesCall["Data"]:

            stargates[eachStargate["stargateID"]] = eachStargate

    else:
         
        raise Exception("Failed to get list of stargates.")

    # Memory cleanup
    del stargatesCall

    print("[{Time}] Aggregating Data...\n".format(Time=getTimeMark()))

    for eachSystemID, eachSystem in systems.items():

        systems[eachSystemID]["constellationName"] = constellations[eachSystem["constellationID"]]["name"]
        systems[eachSystemID]["regionName"] = regions[eachSystem["regionID"]]["name"]

        if "stargateIDs" in systems[eachSystemID]:

            systems[eachSystemID]["connectedSystemIDs"] = []
            systems[eachSystemID]["connectedSystemNames"] = []

            for eachStargate in systems[eachSystemID]["stargateIDs"]:

                systems[eachSystemID]["connectedSystemIDs"].append(stargates[eachStargate]["destination"]["solarSystemID"])
                systems[eachSystemID]["connectedSystemNames"].append(systems[stargates[eachStargate]["destination"]["solarSystemID"]]["name"])

    print("[{Time}] - Exporting Data...\n".format(Time=getTimeMark()))

    with open(str(Path(__file__).parent / "Static" / "geographicInformationV4.json"), "w") as outputFile:
        json.dump(systems, outputFile, indent=1)

except:

    traceback.print_exc()

    error = traceback.format_exc()

    makeLogEntry(sq1Database, "Unknown System Mapper Error", error)

sq1Database.close()

print("\n[{Time}] Concluded!".format(Time=getTimeMark()))
