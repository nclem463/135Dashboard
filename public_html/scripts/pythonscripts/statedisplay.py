#!/usr/bin/env python3
import os
import cgi
import http.cookies
from datetime import datetime
from urllib.parse import quote

form = cgi.FieldStorage()
saved_name = ''
saved_email = ''
saved_message = ''
saved_timestamp = ''
is_post = False

if os.environ.get('REQUEST_METHOD') == 'POST':
    is_post = True
    saved_name = form.getvalue('name', '')
    saved_email = form.getvalue('email', '')
    saved_message = form.getvalue('message', '')
    saved_timestamp = datetime.now().strftime("%A, %B %d, %Y %I:%M:%S %p %Z")
    
    print("Content-Type: text/html")
    print(f"Set-Cookie: name={quote(saved_name)}; path=/")
    print(f"Set-Cookie: email={quote(saved_email)}; path=/")
    print(f"Set-Cookie: message={quote(saved_message)}; path=/")
    print(f"Set-Cookie: timestamp={quote(saved_timestamp)}; path=/")
    print()
else:
    cookie = http.cookies.SimpleCookie()
    cookie_string = os.environ.get('HTTP_COOKIE', '')
    if cookie_string:
        cookie.load(cookie_string)
    
    saved_name = cookie.get('name').value if 'name' in cookie else ''
    saved_email = cookie.get('email').value if 'email' in cookie else ''
    saved_message = cookie.get('message').value if 'message' in cookie else ''
    saved_timestamp = cookie.get('timestamp').value if 'timestamp' in cookie else ''
    
    print("Content-Type: text/html\n")

print("<html><head><title>State Management - Display</title></head><body>")
print("<h1>Saved Data Display</h1>")
print("<p>Data retrieved from Python Cookies</p>")

if is_post:
    print("<p>Data successfully saved to cookies!</p>")

if saved_name or saved_email or saved_message:
    print(f"<p><strong>Name:</strong> {saved_name}</p>")
    print(f"<p><strong>Email:</strong> {saved_email}</p>")
    print(f"<p><strong>Message:</strong> {saved_message}</p>")
    if saved_timestamp:
        print(f"<p><strong>Last Updated:</strong> {saved_timestamp}</p>")
else:
    print("<p>No data available in cookies. Please go back and enter some data.</p>")

print('<p><a href="/scripts/pythonscripts/state.py">Back to Input Form</a></p>')
print("</body></html>")
