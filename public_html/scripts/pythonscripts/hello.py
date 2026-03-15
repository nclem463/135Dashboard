#!/usr/bin/env python3
import os
from datetime import datetime
print("Content-Type: text/html\n")
team_members = ["Nicholas Clements"]
language = "Python"
current_datetime = datetime.now().strftime("%A, %B %d, %Y %I:%M:%S %p %Z")
ip_address = os.environ.get('REMOTE_ADDR', 'Unknown')
print("<html><head><title>Hello from Python Team</title></head><body>")
print("<h1>Greetings from Our Python Development Team!</h1>")
print("<p>Team Members:</p>")
print("<ul>")
for member in team_members:
    print(f"<li>{member}</li>")
print("</ul>")
print(f"<p>Programming Language: {language}</p>")
print(f"<p>Page Generated: {current_datetime}</p>")
print(f"<p>Your IP Address: {ip_address}</p>")
print("</body></html>")