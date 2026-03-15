#include <iostream>
#include <string>
#include <map>
#include <algorithm>

using namespace std;

extern char** environ;

string htmlEscape(const string& data) {
    string buffer;
    for (char c : data) {
        switch(c) {
            case '&':  buffer += "&amp;";  break;
            case '<':  buffer += "&lt;";   break;
            case '>':  buffer += "&gt;";   break;
            case '"':  buffer += "&quot;"; break;
            case '\'': buffer += "&#39;";  break;
            default:   buffer += c;        break;
        }
    }
    return buffer;
}

int main() {
    cout << "Content-Type: text/html\n\n";
    
    map<string, string> env_vars;
    for (char** env = environ; *env != nullptr; env++) {
        string env_str(*env);
        size_t pos = env_str.find('=');
        if (pos != string::npos) {
            string key = env_str.substr(0, pos);
            string value = env_str.substr(pos + 1);
            env_vars[key] = value;
        }
    }
    
    cout << "<html><head><title>Environment Variables</title></head><body>\n";
    cout << "<h1>Environment Variables</h1>\n";
    cout << "<table border='1'>\n<tr><th>Variable Name</th><th>Value</th></tr>\n";
    
    for (const auto& pair : env_vars) {
        cout << "<tr><td>" << htmlEscape(pair.first) << "</td><td>" << htmlEscape(pair.second) << "</td></tr>\n";
    }
    
    cout << "</table>\n</body></html>\n";
    
    return 0;
}