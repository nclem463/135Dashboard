#!/usr/bin/env python3
import os
import sys
import cgi
from datetime import datetime
from urllib.parse import parse_qs
import socket

print("Content-Type: text/html\n")

method = os.environ.get('REQUEST_METHOD', 'GET')

data = {}
if method == 'GET':
    query_string = os.environ.get('QUERY_STRING', '')
    data = parse_qs(query_string)
    data = {k: v[0] if len(v) == 1 else v for k, v in data.items()}
elif method == 'POST':
    form = cgi.FieldStorage()
    for key in form.keys():
        data[key] = form.getvalue(key)
elif method in ['PUT', 'DELETE']:
    content_length = int(os.environ.get('CONTENT_LENGTH', 0))
    if content_length > 0:
        body = sys.stdin.read(content_length)
        data = parse_qs(body)
        data = {k: v[0] if len(v) == 1 else v for k, v in data.items()}

hostname = socket.gethostname()
current_datetime = datetime.now().strftime("%A, %B %d, %Y %I:%M:%S %p %Z")
user_agent = os.environ.get('HTTP_USER_AGENT', 'Unknown')
ip_address = os.environ.get('REMOTE_ADDR', 'Unknown')
content_type = os.environ.get('CONTENT_TYPE', 'Not specified')

print("<html><head><title>Echo Response</title></head><body>")
print("<h1>Echo Response</h1>")
print("<h2>Request Info</h2>")
print(f"<p>Method: {method}</p>")
print(f"<p>Content Type: {content_type}</p>")
print(f"<p>Hostname: {hostname}</p>")
print(f"<p>Time: {current_datetime}</p>")
print(f"<p>User Agent: {user_agent}</p>")
print(f"<p>IP: {ip_address}</p>")
print("<h2>Data Received</h2>")

if not data:
    print("<p>No data</p>")
else:
    print("<table border='1'>")
    print("<tr><th>Field</th><th>Value</th></tr>")
    for key, value in data.items():
        print(f"<tr><td>{key}</td><td>{value}</td></tr>")
    print("</table>")

print("</body></html>")