# Fahim MCP TLS Setup (Herd on Windows)

## Problem
OpenCode (Node.js) does not trust Herd's self-signed certificate by default.
The Fahim MCP endpoint `https://ai-sh.test/mcp/fahim` fails with:

```
Error: unable to verify the first certificate
```

## Solution

Set the `NODE_EXTRA_CA_CERTS` environment variable to point to Herd's root CA.

### One-time setup (run in PowerShell)

```powershell
$ca = "$env:USERPROFILE\.config\herd\config\valet\CA\LaravelValetCASelfSigned.crt"
[Environment]::SetEnvironmentVariable('NODE_EXTRA_CA_CERTS', $ca, 'User')
Write-Host "Set NODE_EXTRA_CA_CERTS = $ca"
```

### Verify (new terminal required)

```powershell
opencode mcp debug fahim
```

Expected output:
```
HTTP response: 200 OK
Server info: {"name":"Fahim Server","version":"0.4.0"}
```

### Restart opencode

After setting the env var, **close and reopen all opencode windows** so they pick up the new `NODE_EXTRA_CA_CERTS`.

### Why not install into Windows trust store?

Installing the CA system-wide (via `certutil`) works too, but it affects every
application on the machine. Setting `NODE_EXTRA_CA_CERTS` is scoped to Node.js
only and is easily reversible.

## If you ever change Herd CA

If you regenerate Herd's CA (e.g. after reinstall), the path stays the same but
the certificate file changes. Just re-run the one-time setup above.
