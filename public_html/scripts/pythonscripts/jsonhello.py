#!/usr/bin/env python3
import os
import json
from datetime import datetime
print("Content-Type: application/json\n")
team_members = ["Nicholas Clements"]
language = "Python"
current_datetime = datetime.now().strftime("%A, %B %d, %Y %I:%M:%S %p %Z")
ip_address = os.environ.get('REMOTE_ADDR', 'Unknown')
response = {
    "greeting": "Greetings from Our Python Development Team!",
    "team_members": team_members,
    "programming_language": language,
    "page_generated": current_datetime,
    "client_ip_address": ip_address
}
print(json.dumps(response))