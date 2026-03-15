#include <iostream>
#include <string>
#include <map>
#include <sstream>

using namespace std;

string getEnv(const char* name) {
    const char* val = getenv(name);
    return val ? string(val) : "";
}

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

string urlDecode(const string& str) {
    string result;
    for (size_t i = 0; i < str.length(); i++) {
        if (str[i] == '%' && i + 2 < str.length()) {
            int value;
            sscanf(str.substr(i + 1, 2).c_str(), "%x", &value);
            result += static_cast<char>(value);
            i += 2;
        } else if (str[i] == '+') {
            result += ' ';
        } else {
            result += str[i];
        }
    }
    return result;
}

map<string, string> parseCookies(const string& cookie_str) {
    map<string, string> cookies;
    stringstream ss(cookie_str);
    string pair;
    
    while (getline(ss, pair, ';')) {
        size_t start = pair.find_first_not_of(" ");
        if (start != string::npos) {
            pair = pair.substr(start);
        }
        
        size_t pos = pair.find('=');
        if (pos != string::npos) {
            string key = pair.substr(0, pos);
            string value = urlDecode(pair.substr(pos + 1));
            cookies[key] = value;
        }
    }
    
    return cookies;
}

int main() {
    string query_string = getEnv("QUERY_STRING");
    
    if (query_string.find("clear=1") != string::npos) {
        string script_name = getEnv("SCRIPT_NAME");
        cout << "Content-Type: text/html\n";
        cout << "Set-Cookie: name=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/\n";
        cout << "Set-Cookie: email=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/\n";
        cout << "Set-Cookie: message=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/\n";
        cout << "Set-Cookie: timestamp=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/\n";
        cout << "Location: " << (script_name.empty() ? "state-cpp.cgi" : script_name) << "\n\n";
        return 0;
    }
    
    cout << "Content-Type: text/html\n\n";
    
    string cookie_str = getEnv("HTTP_COOKIE");
    map<string, string> cookies = parseCookies(cookie_str);
    
    string saved_name = cookies["name"];
    string saved_email = cookies["email"];
    string saved_message = cookies["message"];
    string saved_timestamp = cookies["timestamp"];
    
    cout << "<html><head><title>State Management - Input</title></head><body>\n";
    cout << "<h1>State Management Demo</h1>\n";
    cout << "<p>Data persists across page views (C++ Cookies)</p>\n";
    cout << "<form action=\"/scripts/cscripts/statedisplaycpp.cgi\" method=\"POST\">\n";
    cout << "<label>Name:</label><br>\n";
    cout << "<input type=\"text\" name=\"name\" required><br>\n";
    cout << "<label>Email:</label><br>\n";
    cout << "<input type=\"email\" name=\"email\" required><br>\n";
    cout << "<label>Message:</label><br>\n";
    cout << "<textarea name=\"message\" required></textarea><br>\n";
    cout << "<button type=\"submit\">Save & View Data</button>\n";
    cout << "<button type=\"button\" onclick=\"if(confirm('Clear all saved data?')) window.location.href='?clear=1'\">Clear Data</button>\n";
    cout << "</form>\n";
    
    if (!saved_name.empty() || !saved_email.empty() || !saved_message.empty()) {
        cout << "<h2>Currently Saved Data</h2>\n";
        cout << "<p>Name: " << htmlEscape(saved_name) << "</p>\n";
        cout << "<p>Email: " << htmlEscape(saved_email) << "</p>\n";
        cout << "<p>Message: " << htmlEscape(saved_message) << "</p>\n";
        if (!saved_timestamp.empty()) {
            cout << "<p>Last Updated: " << htmlEscape(saved_timestamp) << "</p>\n";
        }
    } else {
        cout << "<p>No data saved yet. Fill out the form above to save data.</p>\n";
    }
    
    cout << "</body></html>\n";
    
    return 0;
}