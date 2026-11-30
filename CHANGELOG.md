# Changelog

## 1.0.0-beta1 — 2026-11-30

Migrated to AI Mate 1.0, which replaced the MCP server with a native CLI. Beta for as long as AI Mate 1.0 itself is in beta.

- **Breaking:** requires `symfony/ai-mate` ^1.0 (currently beta: consumers need `minimum-stability: beta`); `mcp/sdk` is no longer a dependency. Stay on 0.2 for Mate 0.x
- **Breaking:** agents call the tools via `vendor/bin/mate tools:call <tool> --<param>=<value>` (was the MCP server / `mcp:tools:call '<json>'`)
- **Breaking:** removed `request_breakdown`; the official extension's `time` collector covers it (events per category, slowest first)
- **Breaking:** every result, errors included, is wrapped in Mate's untrusted-data envelope (`_security_notice` + `untrusted_data`) via `ResponseEncoder::encodeUntrusted()`. Output is compact JSON, or TOON when `helgesverre/toon` is installed. Invalid UTF-8 and non-finite numbers are still replaced, with an `_encoding_warning`, instead of failing the call
- Tools are declared with Mate's own `#[MateTool]` attribute instead of `#[McpTool]`; names and parameters are unchanged
- The in-process profile cache no longer spans tool calls, since every `tools:call` is a fresh process
- README rewritten; removed the workaround for the official bridge's lazy-proxy error on PHP < 8.4, as upstream no longer declares those services lazy

## 0.2.0 — 2026-07-14

- All project text (comments, tool descriptions, error messages, docs) translated to English
- Truncation signal now consistent everywhere: `profile_diff` and `detect_n_plus_one` report `sql_shape_truncated`/`sample_sql_truncated` for truncated SQL; the shape limit is unified at 400 characters (was 300 in `profile_diff` and `likely_parent`)
- One consistent fallback message for `origin` when backtraces are missing (points to `doctrine.dbal.profiling_collect_backtrace`)
- `profile_diff` now names the token when a profile cannot be read

## 0.1.0 — 2026-07-14

First release.

- Five MCP tools for AI Mate: `slow_queries`, `detect_n_plus_one`, `request_breakdown`, `profile_diff` and `explain_query`
- OOM protection: oversized profiles are skipped (`skrepr_mate.max_profile_bytes`), with fail-closed detection if Symfony's profiler path scheme ever changes
- In-process cache of distilled profiles (the MCP server is long-lived)
- `explain_query` refuses multi-statements and runs `EXPLAIN ANALYZE` only for `SELECT`/`WITH`
- Tool output follows the Mate design principles: normalized query shapes, hard limits with a truncation signal
- Configuration via `skrepr_mate.profiler_dir`, `skrepr_mate.database_url` and `skrepr_mate.max_profile_bytes`
