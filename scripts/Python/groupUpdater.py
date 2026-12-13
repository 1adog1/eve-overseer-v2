import time
import traceback

from datetime import datetime, timezone

import mysql.connector as DatabaseConnector

from OverhaulConfig import Config
import SDE


configVariables = Config()

def getTimeMark():

    currentTime = datetime.now(timezone.utc)
    return currentTime.strftime("%d %B, %Y - %H:%M:%S EVE")

def makeLogEntry(passedDatabase, logType, logStatement):

    loggingCursor = passedDatabase.cursor(buffered=True)

    logInsert = "INSERT INTO logs (timestamp, type, actor, details) VALUES (%s, %s, %s, %s)"
    loggingCursor.execute(logInsert, (int(time.time()), logType, "[Group Updater]", logStatement))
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

    language = "en"
    types = []
    groups = []
    categories = []

    print("[{Time}] Getting Categories...\n".format(Time=getTimeMark()))

    categoriesCall = SDEHandler.call(table="categories", extension=".jsonl", retries=1)

    if categoriesCall["Success"]:

        for eachCategory in categoriesCall["Data"]:

            categories.append({
                "ID": eachCategory["categoryID"], 
                "Name": eachCategory["name"][language]
            })

    else:
         
        raise Exception("Failed to get list of categories.")

    # Memory cleanup
    del categoriesCall

    print("[{Time}] Getting Groups...\n".format(Time=getTimeMark()))

    groupsCall = SDEHandler.call(table="groups", extension=".jsonl", retries=1)

    if groupsCall["Success"]:

        for eachGroup in groupsCall["Data"]:

            groups.append({
                "ID": eachGroup["groupID"],
                "Name": eachGroup["name"][language],
                "Category ID": eachGroup["categoryID"]
            })

    else:
         
        raise Exception("Failed to get list of groups.")

    # Memory cleanup
    del groupsCall

    print("[{Time}] Getting Types...\n".format(Time=getTimeMark()))

    typesCall = SDEHandler.call(table="types", extension=".jsonl", retries=1)

    if typesCall["Success"]:

        for eachType in typesCall["Data"]:

            types.append({
                "ID": eachType["typeID"],
                "Group ID": eachType["groupID"]
            })

    else:
         
        raise Exception("Failed to get list of types.")

    # Memory cleanup
    del typesCall

    print("[{Time}] Updating Database...".format(Time=getTimeMark()))

    categoryTuples = [(x["ID"], x["Name"]) for x in categories]
    groupsTuple = [(x["ID"], x["Name"], x["Category ID"]) for x in groups]
    typesTuple = [(x["ID"], x["Group ID"]) for x in types]

    deletionCursor = sq1Database.cursor(buffered=True)
    updateCursor = sq1Database.cursor(buffered=True)

    print("[{Time}] Deleting Categories...".format(Time=getTimeMark()))
    deletionCursor.execute("DELETE FROM evecategories")

    print("[{Time}] Inserting Categories...".format(Time=getTimeMark()))
    categoryUpdate = "INSERT INTO evecategories (id, name) VALUES (%s, %s)"
    updateCursor.executemany(categoryUpdate, categoryTuples)

    print("[{Time}] Deleting Groups...".format(Time=getTimeMark()))
    deletionCursor.execute("DELETE FROM evegroups")

    print("[{Time}] Inserting Groups...".format(Time=getTimeMark()))
    groupUpdate = "INSERT INTO evegroups (id, name, categoryid) VALUES (%s, %s, %s)"
    updateCursor.executemany(groupUpdate, groupsTuple)

    print("[{Time}] Deleting Types...".format(Time=getTimeMark()))
    deletionCursor.execute("DELETE FROM evetypes")

    print("[{Time}] Inserting Types...".format(Time=getTimeMark()))
    typeUpdate = "INSERT INTO evetypes (id, groupid) VALUES (%s, %s)"
    updateCursor.executemany(typeUpdate, typesTuple)

    print("[{Time}] Committing Transaction...\n".format(Time=getTimeMark()))
    sq1Database.commit()

    deletionCursor.close()
    updateCursor.close()

except:

    traceback.print_exc()

    error = traceback.format_exc()

    makeLogEntry(sq1Database, "Unknown Group Updater Error", error)

sq1Database.close()

print("\n[{Time}] Concluded!".format(Time=getTimeMark()))
