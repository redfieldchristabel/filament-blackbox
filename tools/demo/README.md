# Demo app (screenshots only)

A throwaway Laravel + Filament panel that uses this checkout of the plugin, seeded with made-up people
(Aisha Rahman, Daniel Okafor, Mei Lin) and about two weeks of real laravel-auditing history.
It is only used to take the README screenshots and is not part of the package (`/tools` is export-ignored).

```bash
tools/demo/run.sh              # builds tools/demo/.app on first run, seeds it, serves http://127.0.0.1:8765/admin
                               # login: aisha@example.test / password
node tools/demo/shoot.mjs      # raw screenshots + a short clip in tools/demo/shots/ (needs Playwright + Chromium)
tools/demo/finish.sh           # README images, the 1280x720 cover and the animated preview in images/
tools/demo/run.sh stop         # removes the container
```

Re-running `run.sh` reseeds the database, so the screenshots always start from the same story.
The files in `stubs/` are copied over the fresh app on every start.
