FROM debian:bookworm-slim AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        build-essential \
        ca-certificates \
        cmake \
        ninja-build \
        pkg-config \
        libsodium-dev \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /src
COPY backend-relay ./backend-relay
COPY protocol ./protocol

RUN cmake -S backend-relay -B /build -G Ninja -DCMAKE_BUILD_TYPE=Release \
    && cmake --build /build

FROM debian:bookworm-slim AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        libsodium23 \
    && rm -rf /var/lib/apt/lists/*

COPY --from=build /build/npshop-relay /usr/local/bin/npshop-relay

EXPOSE 28080/udp

ENTRYPOINT ["/usr/local/bin/npshop-relay"]
CMD ["--host", "0.0.0.0", "--port", "28080"]
