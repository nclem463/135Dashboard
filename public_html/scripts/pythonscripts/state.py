#!/usr/bin/env python3
import os
import http.cookies
import cgi

cookie = http.cookies.SimpleCookie()
cookie_string = os.environ.get('HTTP_COOKIE', '')
if cookie_string:
    cookie.load(cookie_string)

query_string = os.environ.get('QUERY_STRING', '')
if 'clear=1' in query_string:
    print("Content-Type: text/html")
    print("Set-Cookie: name=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/")
    print("Set-Cookie: email=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/")
    print("Set-Cookie: message=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/")
    print("Set-Cookie: timestamp=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/")
    print(f"Location: {os.environ.get('SCRIPT_NAME', 'state-python.py')}")
    print()
    exit()

print("Content-Type: text/html\n")

saved_name = cookie.get('name').value if 'name' in cookie else ''
saved_email = cookie.get('email').value if 'email' in cookie else ''
saved_message = cookie.get('message').value if 'message' in cookie else ''
saved_timestamp = cookie.get('timestamp').value if 'timestamp' in cookie else ''

print("<html><head><title>State Management - Input</title></head><body>")
print("<h1>State Management Demo</h1>")
print("<p>Data persists across page views (Python Cookies)</p>")
print('<form action="/scripts/pythonscripts/statedisplay.py" method="POST">')
print("<label>Name:</label><br>")
print('<input type="text" name="name" required><br>')
print("<label>Email:</label><br>")
print('<input type="email" name="email" required><br>')
print("<label>Message:</label><br>")
print('<textarea name="message" required></textarea><br>')
print('<button type="submit">Save & View Data</button>')
print('<button type="button" onclick="if(confirm(\'Clear all saved data?\')) window.location.href=\'?clear=1\'">Clear Data</button>')
print("</form>")

if saved_name or saved_email or saved_message:
    print("<h2>Currently Saved Data</h2>")
    print(f"<p><strong>Name:</strong> {saved_name}</p>")
    print(f"<p><strong>Email:</strong> {saved_email}</p>")
    print(f"<p><strong>Message:</strong> {saved_message}</p>")
    if saved_timestamp:
        print(f"<p><strong>Last Updated:</strong> {saved_timestamp}</p>")
else:
    print("<p>No data saved yet. Fill out the form above to save data.</p>")

print("</body></html>")