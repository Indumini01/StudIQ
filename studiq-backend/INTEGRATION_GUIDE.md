# StudIQ Backend — Integration Guide

## 1. Setup

1. Copy the `studiq-backend/` folder into your web root (e.g. `htdocs/` or `public_html/`).
2. Import `database.sql` into MySQL via phpMyAdmin.
3. Edit `config/database.php`:
   - Set `DB_PASS` to your MySQL password
   - Set `JWT_SECRET` to a long random string (64+ chars)
   - Set `BASE_URL` to your live domain
4. Make `uploads/` writable: `chmod 755 studiq-backend/uploads`
5. Include `studiq-api.js` in every HTML page.

## 2. Auth Flow

### Signup (signup.html)
```js
document.getElementById('signupForm').addEventListener('submit', async e => {
    e.preventDefault();
    try {
        await StudIQ.signup(name.value, email.value, password.value, 'student');
        window.location.href = 'login.html';
    } catch (err) {
        errorBox.textContent = err.message;
        errorBox.style.display = 'block';
    }
});
```

### Login (login.html)
```js
document.getElementById('loginForm').addEventListener('submit', async e => {
    e.preventDefault();
    try {
        await StudIQ.login(email.value, password.value);
        window.location.href = 'dashboard.html';
    } catch (err) {
        errorBox.textContent = err.message;
        errorBox.style.display = 'block';
    }
});
```

### Protect every dashboard page — add at top of <script>
```js
(function () { if (!StudIQ.isLoggedIn()) window.location.href = 'login.html'; })();
```

### Logout (logout.html)
The page already redirects — just call:
```js
StudIQ.logout(); // clears token + redirects
```

## 3. Calendar (calendar.html)

Replace the FullCalendar dummy events with real API data:
```js
// Inside DOMContentLoaded, after calendar.render():
StudIQ.getEvents().then(res => {
    res.data.events.forEach(ev => calendar.addEvent({
        id:    ev.id,
        title: ev.title,
        start: ev.start_date,
        end:   ev.end_date,
        color: ev.color,
    }));
});

// On select (create):
select: async function(info) {
    const title = prompt('Session name:');
    if (!title) return;
    const res = await StudIQ.addEvent({ title, start_date: info.startStr, end_date: info.endStr });
    calendar.addEvent({ id: res.data.id, title, start: info.startStr, end: info.endStr });
},

// On eventClick (edit/delete):
eventClick: async function(info) {
    const action = confirm('Delete this event?');
    if (action) {
        await StudIQ.deleteEvent(info.event.id);
        info.event.remove();
    }
},
```

## 4. Weekly Plan (weekly-child.html)

```js
// Save plan:
async function saveWeeklyPlan() {
    const days = [...document.querySelectorAll('.day-row')].map(row => ({
        day_name:  row.querySelector('.day-name').textContent,
        goal_text: row.querySelector('input').value,
        is_done:   row.querySelector('.check-btn').classList.contains('done') ? 1 : 0,
    }));
    await StudIQ.savePlan({
        week_label: 'Week 1: Feb 23 - Mar 01',
        week_start: '2026-02-23',
        week_end:   '2026-03-01',
        days,
    });
    alert('Plan saved!');
}
```

## 5. Progress Tracking (progress-tracking.html)

```js
// On page load, fetch real scores:
const res = await StudIQ.getProgress('daily');
document.getElementById('score-num').textContent = res.data.overall + '%';
res.data.subjects.forEach(s => { /* update bar widths */ });

// Log a new score:
await StudIQ.logProgress({ subject: 'Mathematics', score: 92 });
```

## 6. Parent Portal (parents.html)

```js
// Load overview for linked child (get child list first):
const kids = await StudIQ.getChildren();
const childId = kids.data.children[0].id;
const ov = await StudIQ.getChildOverview(childId);

// Send encouragement message:
await StudIQ.sendMessage(childId, 'Great job on maths today! Keep it up!');
```

## 7. Rewards (rewards.html)

```js
// Load rewards + balance:
const res = await StudIQ.getRewards();
document.getElementById('balanceText').textContent = res.data.balance.toLocaleString();

// Redeem:
async function claimReward(rewardId) {
    try {
        const res = await StudIQ.redeemReward(rewardId);
        document.getElementById('balanceText').textContent = res.data.new_balance.toLocaleString();
        showToast(res.message);
    } catch (err) {
        showToast(err.message);
    }
}
```

## 8. All API Endpoints Summary

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | /auth/signup.php | No | Register |
| POST | /auth/login.php | No | Login → returns token |
| POST | /auth/logout.php | No | Client clears token |
| POST | /auth/reset_request.php | No | Send reset email |
| POST | /auth/reset_password.php | No | Set new password |
| GET/PUT | /user/profile.php | Yes | View/update profile |
| POST | /user/upload_photo.php | Yes | Upload avatar |
| GET/POST/PUT/DELETE | /calendar/events.php | Yes | CRUD calendar events |
| GET/POST | /weekly/plans.php | Yes | Save/load weekly goals |
| GET/POST | /progress/tracking.php | Yes | Progress scores |
| GET/POST/DELETE | /progress/history.php | Yes | Study session history |
| GET/POST | /parents/link_child.php | Parent | Link student account |
| GET | /parents/overview.php | Parent | Child dashboard stats |
| GET/POST | /parents/messages.php | Yes | Parent↔child messages |
| GET/PUT | /parents/privacy.php | Yes | Privacy settings |
| GET/POST/DELETE | /rewards/store.php | Yes | Manage rewards |
| GET/POST | /rewards/redeem.php | Yes | Redeem + history |
