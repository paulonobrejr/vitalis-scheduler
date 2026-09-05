# Script for the demo GIF/video (~90 seconds)

Each step below was manually validated against the app running via
`docker compose up`. Record with any simple tool (Xbox Game Bar —
`Win+G` — ScreenToGif, or similar), browser at `http://localhost:5173`.

1. **Login screen** — show the two demo accounts listed.
2. Sign in as **reception** (`reception@vitalis.example` / `password`).
3. **Kanban loads** with the Scheduled / Confirmed / In Progress columns,
   each card showing patient, practitioner and a colored status badge.
4. Click **"+ Schedule appointment"**, select a patient, a practitioner and
   a future time within business hours (Mon-Fri, 8am-6pm) → **Schedule**.
   The new card appears in the Scheduled column.
5. On the newly created card, click **"Confirmed"** → the card moves to the
   Confirmed column instantly.
6. On another card (Confirmed), click **"Cancelled"** → fill in the reason,
   choose "Patient" or "Clinic" → confirm.
7. Go to the **"History"** tab → show the cancelled appointment (with reason
   and "✕ Cancelled" badge) next to a "⚠ No-Show" one — highlight that the
   icons and colors differ, not just the color.
8. Click **"Sign out"**, sign in as **practitioner**
   (`practitioner@vitalis.example` / `password`) → show that the kanban now
   only lists **that** practitioner's schedule (far fewer cards than
   reception's view).
9. (Optional, shows notification isolation) Open
   `http://localhost:8025` (Mailpit) in another tab and show the
   confirmation/cancellation email that actually arrived, processed by the
   queue.

After recording, save it as `docs/demo.gif` (or link to a short video) and
update the "Demo" section of `README.md` with the final link.
