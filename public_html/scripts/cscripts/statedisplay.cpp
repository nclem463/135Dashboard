#include <iostream>
#include <string>
#include <map>
#include <sstream>
#include <ctime>

using namespace std;

string getEnv(const char* name) {
    const char* val = getenv(name);
    return val ? string(val) : "";
}

string getCurrentDateTime() {
    time_t now = time(0);
    tm* ltm = localtime(&now);
    char buffer[100];
    strftime(buffer, sizeof(buffer), "%A, %B %d, %Y %I:%M:%S %p", ltm);
    return string(buffer);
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

string urlEncode(const string& str) {
    ostringstream escaped;
    for (char c : str) {
        if (isalnum(c) || c == '-' || c == '_' || c == '.' || c == '~') {
            escaped << c;
        } else if (c == ' ') {
            escaped << '+';
        } else {
            escaped << '%' << hex << (int)(unsigned char)c;
        }
    }
    return escaped.str();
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

map<string, string> parseQueryString(const string& query) {
    map<string, string> params;
    stringstream ss(query);
    string pair;
    
    while (getline(ss, pair, '&')) {
        size_t pos = pair.find('=');
        if (pos != string::npos) {
            string key = urlDecode(pair.substr(0, pos));
            string value = urlDecode(pair.substr(pos + 1));
            params[key] = value;
        }
    }
    
    return params;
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
    string method = getEnv("REQUEST_METHOD");
    string saved_name, saved_email, saved_message, saved_timestamp;
    bool is_post = false;
    
    if (method == "POST") {
        is_post = true;
        
        string content_length_str = getEnv("CONTENT_LENGTH");
        if (!content_length_str.empty()) {
            int content_length = stoi(content_length_str);
            if (content_length > 0) {
                char* buffer = new char[content_length + 1];
                cin.read(buffer, content_length);
                buffer[content_length] = '\0';
                map<string, string> data = parseQueryString(string(buffer));
                delete[] buffer;
                
                saved_name = data["name"];
                saved_email = data["email"];
                saved_message = data["message"];
                saved_timestamp = getCurrentDateTime();
                
                cout << "Content-Type: text/html\n";
                cout << "Set-Cookie: name=" << urlEncode(saved_name) << "; path=/\n";
                cout << "Set-Cookie: email=" << urlEncode(saved_email) << "; path=/\n";
                cout << "Set-Cookie: message=" << urlEncode(saved_message) << "; path=/\n";
                cout << "Set-Cookie: timestamp=" << urlEncode(saved_timestamp) << "; path=/\n";
                cout << "\n";
            }
        }
    } else {
        string cookie_str = getEnv("HTTP_COOKIE");
        map<string, string> cookies = parseCookies(cookie_str);
        
        saved_name = cookies["name"];
        saved_email = cookies["email"];
        saved_message = cookies["message"];
        saved_timestamp = cookies["timestamp"];
        
        cout << "Content-Type: text/html\n\n";
    }
    
    cout << "<html><head><title>State Management - Display</title></head><body>\n";
    cout << "<h1>Saved Data Display</h1>\n";
    cout << "<p>Data retrieved from C++ Cookies</p>\n";
    
    if (is_post) {
        cout << "<p>Data successfully saved to cookies!</p>\n";
    }
    
    if (!saved_name.empty() || !saved_email.empty() || !saved_message.empty()) {
        cout << "<p><strong>Name:</strong> " << htmlEscape(saved_name) << "</p>\n";
        cout << "<p><strong>Email:</strong> " << htmlEscape(saved_email) << "</p>\n";
        cout << "<p><strong>Message:</strong> " << htmlEscape(saved_message) << "</p>\n";
        if (!saved_timestamp.empty()) {
            cout << "<p><strong>Last Updated:</strong> " << htmlEscape(saved_timestamp) << "</p>\n";
        }
    } else {
        cout << "<p>No data available in cookies. Please go back and enter some data.</p>\n";
    }
    
    cout << "<p><a href=\"statecpp.cgi\">Back to Input Form</a></p>\n";
    cout << "</body></html>\n";
    
    return 0;
}