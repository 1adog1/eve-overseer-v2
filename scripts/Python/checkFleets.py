import argparse
import base64

from OverhaulConfig import Config
from Fleet_Checker import Controller

argument_parser = argparse.ArgumentParser()
argument_parser.add_argument(
    "-s", 
    "--service", 
    help="run the script as a service", 
    action="store_true"
)
argument_parser.add_argument(
    "-t", 
    "--time", 
    help="time in seconds between service runs", 
    type=int,
    default=15
)
arguments = argument_parser.parse_args()

configVariables = Config()

neucoreAuthHeader = None

if configVariables.eve_auth.auth_type == "Neucore":

    neucoreRawHeader = str(configVariables.neucore_auth.app_id) + ":" + configVariables.neucore_auth.app_secret
    neucoreAuthHeader = "Bearer " + base64.urlsafe_b64encode(neucoreRawHeader.encode("utf-8")).decode()

fleet_checker = Controller(
    database_info = configVariables.database,
    version_variables = configVariables.versioning,
    client_id = configVariables.eve_auth.client_id,
    client_secret = configVariables.eve_auth.client_secret,
    auth_type = configVariables.eve_auth.auth_type,
    core_url = configVariables.neucore_auth.app_url,
    core_auth_header = neucoreAuthHeader
)
fleet_checker.run(
    arguments.service,
    arguments.time
)
