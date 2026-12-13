import json
import time
import traceback

from datetime import datetime, timezone
from pathlib import Path

import mysql.connector as DatabaseConnector

from OverhaulConfig import Config

configVariables = Config()

def getTimeMark():

    currentTime = datetime.now(timezone.utc)
    return currentTime.strftime("%d %B, %Y - %H:%M:%S EVE")

def makeLogEntry(passedDatabase, logType, logStatement):

    loggingCursor = passedDatabase.cursor(buffered=True)

    logInsert = "INSERT INTO logs (timestamp, type, actor, details) VALUES (%s, %s, %s, %s)"
    loggingCursor.execute(logInsert, (int(time.time()), logType, "[System Importer]", logStatement))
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

    with open(str(Path(__file__).parent / "Static" / "geographicInformationV4.json")) as systemsFile:
        systemsData = json.load(systemsFile)

    systemsTuple = [(id, data["regionID"]) for id, data in systemsData.items()]

    deletionCursor = sq1Database.cursor(buffered=True)
    updateCursor = sq1Database.cursor(buffered=True)

    print("[{Time}] Deleting Systems...".format(Time=getTimeMark()))
    deletionCursor.execute("DELETE FROM evesystems")

    print("[{Time}] Inserting Systems...".format(Time=getTimeMark()))
    systemsUpdate = "INSERT INTO evesystems (id, regionid) VALUES (%s, %s)"
    updateCursor.executemany(systemsUpdate, systemsTuple)

    print("[{Time}] Committing Transaction...\n".format(Time=getTimeMark()))
    sq1Database.commit()

    deletionCursor.close()
    updateCursor.close()

except:

    traceback.print_exc()

    error = traceback.format_exc()

    makeLogEntry(sq1Database, "Unknown System Importer Error", error)

sq1Database.close()

print("\n[{Time}] Concluded!".format(Time=getTimeMark()))
