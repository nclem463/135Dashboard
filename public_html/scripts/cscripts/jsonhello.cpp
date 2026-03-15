#include <iostream>
#include <string>
#include <ctime>
#include <vector>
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

string escapeJson(const string& s) {
    string result;
    for (char c : s) {
        if (c == '"') result += "\\\"";
        else if (c == '\\') result += "\\\\";
        else if (c == '\n') result += "\\n";
        else if (c == '\r') result += "\\r";
        else if (c == '\t') result += "\\t";
        else result += c;
    }
    return result;
}

int main() {
    cout << "Content-Type: application/json\n\n";
    
    vector<string> team_members = {"Nicholas Clements"};
    
    string language = "C++";
    string datetime = getCurrentDateTime();
    string ip_address = getEnv("REMOTE_ADDR");
    
    cout << "{\n";
    cout << "\"greeting\": \"Greetings from Our C++ Development Team!\",\n";
    cout << "\"team_members\": [\n";
    
    for (size_t i = 0; i < team_members.size(); i++) {
        cout << "\"" << escapeJson(team_members[i]) << "\"";
        if (i < team_members.size() - 1) cout << ",";
        cout << "\n";
    }
    
    cout << "],\n";
    cout << "\"programming_language\": \"" << escapeJson(language) << "\",\n";
    cout << "\"page_generated\": \"" << escapeJson(datetime) << "\",\n";
    cout << "\"client_ip_address\": \"" << escapeJson(ip_address) << "\"\n";
    cout << "}\n";
    
    return 0;
}