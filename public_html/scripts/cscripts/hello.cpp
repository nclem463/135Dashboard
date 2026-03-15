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

int main() {
    cout << "Content-Type: text/html\n\n";
    
    vector<string> team_members = {"Nicholas Clements"};
    
    string language = "C++";
    string datetime = getCurrentDateTime();
    string ip_address = getEnv("REMOTE_ADDR");
    
    cout << "<html><head><title>Hello from C++ Team</title></head><body>\n";
    cout << "<h1>Greetings from Our C++ Development Team!</h1>\n";
    cout << "<p>Team Members:</p>\n<ul>\n";
    
    for (const auto& member : team_members) {
        cout << "<li>" << member << "</li>\n";
    }
    
    cout << "</ul>\n";
    cout << "<p>Programming Language: " << language << "</p>\n";
    cout << "<p>Page Generated: " << datetime << "</p>\n";
    cout << "<p>Your IP Address: " << ip_address << "</p>\n";
    cout << "</body></html>\n";
    
    return 0;
}