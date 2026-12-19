#include "relay_server.hpp"

#include <cstdlib>
#include <iostream>
#include <string>

int main(int argc, char **argv) {
    npshop::relay::RelayConfig config;

    for (int i = 1; i < argc; ++i) {
        const std::string arg = argv[i];
        if ((arg == "--host" || arg == "-h") && i + 1 < argc) {
            config.bind_host = argv[++i];
        } else if ((arg == "--port" || arg == "-p") && i + 1 < argc) {
            config.port = static_cast<std::uint16_t>(std::strtoul(argv[++i], nullptr, 10));
        } else if (arg == "--help") {
            std::cout << "Usage: npshop-relay [--host 0.0.0.0] [--port 28080]\n";
            return 0;
        }
    }

    npshop::relay::RelayServer server(config);
    return server.Run();
}
