#!/usr/bin/env python3
import os
print("Content-Type: text/html\n")
print("<html><head><title>Environment Variables</title></head><body>")
print("<h1>Environment Variables</h1>")
print("<table border='1'>")
print("<tr><th>Variable Name</th><th>Value</th></tr>")
for key in sorted(os.environ.keys()):
    value = os.environ[key]
    print(f"<tr><td>{key}</td><td>{value}</td></tr>")
print("</table>")
print("</body></html>")