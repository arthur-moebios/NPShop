cmake_minimum_required(VERSION 3.20)
project(npshoponline_relay LANGUAGES CXX)

option(NPSO_ENABLE_SODIUM "Enable libsodium authenticated encryption hooks" ON)

add_executable(npshop-relay
    src/main.cpp
    src/relay_server.cpp
)

target_compile_features(npshop-relay PRIVATE cxx_std_20)
target_include_directories(npshop-relay PRIVATE
    ${CMAKE_CURRENT_SOURCE_DIR}/include
    ${CMAKE_CURRENT_SOURCE_DIR}/../protocol
)

if(NPSO_ENABLE_SODIUM)
    find_package(PkgConfig QUIET)
    if(PkgConfig_FOUND)
        pkg_check_modules(SODIUM QUIET libsodium)
    endif()
    if(SODIUM_FOUND)
        target_compile_definitions(npshop-relay PRIVATE NPSO_HAVE_SODIUM=1)
        target_include_directories(npshop-relay PRIVATE ${SODIUM_INCLUDE_DIRS})
        target_link_libraries(npshop-relay PRIVATE ${SODIUM_LIBRARIES})
    else()
        message(WARNING "libsodium not found; building relay in development plaintext mode")
    endif()
endif()

if(UNIX)
    target_compile_options(npshop-relay PRIVATE -Wall -Wextra -Wpedantic)
endif()
