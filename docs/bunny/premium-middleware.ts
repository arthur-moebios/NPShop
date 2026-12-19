import * as BunnySDK from "@bunny.net/edgescript-sdk";

const VERIFY_URL = (process.env.NPSHOP_EDGE_VERIFY_URL || "").trim();
const VERIFY_TOKEN = (process.env.NPSHOP_EDGE_VERIFY_TOKEN || "").trim();

if (!VERIFY_URL || !VERIFY_TOKEN) {
  throw new Error("Missing NPSHOP_EDGE_VERIFY_URL or NPSHOP_EDGE_VERIFY_TOKEN");
}

BunnySDK.net.http
  .servePullZone({ url: "https://origin-placeholder.local" })
  .onOriginRequest(async ({ request }) => {
    const url = new URL(request.url);

    const g = url.searchParams.get("g") || "";
    const expRaw = url.searchParams.get("exp") || "";
    const sig = url.searchParams.get("sig") || "";
    const exp = Number(expRaw);

    if (!g || !sig || !Number.isFinite(exp)) {
      return new Response("Forbidden", { status: 403 });
    }

    if (Math.floor(Date.now() / 1000) > exp) {
      return new Response("Expired", { status: 403 });
    }

    const verifyResponse = await fetch(VERIFY_URL, {
      method: "POST",
      headers: {
        "content-type": "application/json",
        "x-edge-auth": VERIFY_TOKEN,
      },
      body: JSON.stringify({
        g,
        exp,
        sig,
        path: url.pathname,
      }),
    });

    if (!verifyResponse.ok) {
      return new Response("Premium validation failed", { status: 403 });
    }

    // Remove authorization params from cache key and origin request.
    url.searchParams.delete("g");
    url.searchParams.delete("exp");
    url.searchParams.delete("sig");

    return new Request(url.toString(), request);
  });

