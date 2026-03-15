#include <iostream>
#include <string>
#include <map>
#include <ctime>
#include <sstream>
#include <cstring>
#include <unistd.h>

using namespace std;

string getEnv(const char* name) {
    const char* val = getenv(name);
    return val ? string(val) : "Unknown";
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

int main() {
    cout << "Content-Type: text/html\n\n";
    
    string method = getEnv("REQUEST_METHOD");
    string content_type = getEnv("CONTENT_TYPE");
    string hostname;
    char host_buffer[256];
    if (gethostname(host_buffer, sizeof(host_buffer)) == 0) {
        hostname = host_buffer;
    } else {
        hostname = "Unknown";
    }
    string datetime = getCurrentDateTime();
    string user_agent = getEnv("HTTP_USER_AGENT");
    string ip_address = getEnv("REMOTE_ADDR");
    
    map<string, string> data;
    
    if (method == "GET") {
        string query_string = getEnv("QUERY_STRING");
        if (!query_string.empty() && query_string != "Unknown") {
            data = parseQueryString(query_string);
        }
    } else if (method == "POST" || method == "PUT" || method == "DELETE") {
        string content_length_str = getEnv("CONTENT_LENGTH");
        if (content_length_str != "Unknown") {
            int content_length = stoi(content_length_str);
            if (content_length > 0) {
                char* buffer = new char[content_length + 1];
                cin.read(buffer, content_length);
                buffer[content_length] = '\0';
                data = parseQueryString(string(buffer));
                delete[] buffer;
            }
        }
    }
    
    cout << "<html><head><title>Echo Response</title></head><body>\n";
    cout << "<h1>Echo Response</h1>\n";
    cout << "<h2>Request Info</h2>\n";
    cout << "<p>Method: " << htmlEscape(method) << "</p>\n";
    cout << "<p>Content Type: " << htmlEscape(content_type) << "</p>\n";
    cout << "<p>Hostname: " << htmlEscape(hostname) << "</p>\n";
    cout << "<p>Time: " << htmlEscape(datetime) << "</p>\n";
    cout << "<p>User Agent: " << htmlEscape(user_agent) << "</p>\n";
    cout << "<p>IP: " << htmlEscape(ip_address) << "</p>\n";
    
    cout << "<h2>Data Received</h2>\n";
    
    if (data.empty()) {
        cout << "<p>No data</p>\n";
    } else {
        cout << "<table border='1'>\n<tr><th>Field</th><th>Value</th></tr>\n";
        for (const auto& pair : data) {
            cout << "<tr><td>" << htmlEscape(pair.first) << "</td><td>" << htmlEscape(pair.second) << "</td></tr>\n";
        }
        cout << "</table>\n";
    }
    
    cout << "</body></html>\n";
    
    return 0;
}