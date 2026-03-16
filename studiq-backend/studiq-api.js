// ================================================================
//  StudIQ — studiq-api.js
//  Add this to every HTML page: <script src="../studiq-api.js"></script>
//  Adjust API_BASE to match your server path.
// ================================================================

const API_BASE = 'http://localhost:8000/studiq-backend/api'; // <- CHANGE in production

const StudIQ = {

    // ── Token / User helpers ─────────────────────────────────────
    getToken:  ()  => localStorage.getItem('studiq_token'),
    setToken:  (t) => localStorage.setItem('studiq_token', t),
    clearToken:()  => localStorage.removeItem('studiq_token'),
    getUser:   ()  => JSON.parse(localStorage.getItem('studiq_user') || '{}'),
    setUser:   (u) => localStorage.setItem('studiq_user', JSON.stringify(u)),
    clearUser: ()  => localStorage.removeItem('studiq_user'),
    isLoggedIn:()  => !!StudIQ.getToken(),

    logout() {
        this.clearToken();
        this.clearUser();
        window.location.href = 'logout.html';
    },

    // ── Core fetch wrapper ───────────────────────────────────────
    async request(endpoint, method = 'GET', body = null) {
        const headers = { 'Content-Type': 'application/json' };
        const token   = this.getToken();
        if (token) headers['Authorization'] = 'Bearer ' + token;

        const opts = { method, headers };
        if (body) opts.body = JSON.stringify(body);

        const res  = await fetch(API_BASE + endpoint, opts);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Request failed');
        return data;
    },

    // ── Auth ─────────────────────────────────────────────────────
    async login(email, password) {
        const res = await this.request('/auth/login.php', 'POST', { email, password });
        this.setToken(res.data.token);
        this.setUser(res.data.user);
        return res.data;
    },
    signup(fullname, email, password, role = 'student') {
        return this.request('/auth/signup.php', 'POST', { fullname, email, password, role });
    },
    forgotPassword(email) {
        return this.request('/auth/reset_request.php', 'POST', { email });
    },
    resetPassword(token, new_password) {
        return this.request('/auth/reset_password.php', 'POST', { token, new_password });
    },

    // ── User Profile ─────────────────────────────────────────────
    getProfile()      { return this.request('/user/profile.php'); },
    updateProfile(d)  { return this.request('/user/profile.php', 'PUT', d); },
    // Photo upload uses FormData — call directly with fetch, not this helper

    // ── Calendar ─────────────────────────────────────────────────
    getEvents()        { return this.request('/calendar/events.php'); },
    addEvent(d)        { return this.request('/calendar/events.php', 'POST', d); },
    updateEvent(d)     { return this.request('/calendar/events.php', 'PUT',  d); },
    deleteEvent(id)    { return this.request('/calendar/events.php?id=' + id, 'DELETE'); },

    // ── Weekly Plans ─────────────────────────────────────────────
    getPlans()  { return this.request('/weekly/plans.php'); },
    savePlan(d) { return this.request('/weekly/plans.php', 'POST', d); },

    // ── Progress ─────────────────────────────────────────────────
    getProgress(view = 'daily') { return this.request('/progress/tracking.php?view=' + view); },
    logProgress(d)              { return this.request('/progress/tracking.php', 'POST', d); },
    getHistory(page = 1)        { return this.request('/progress/history.php?page=' + page); },
    logSession(d)               { return this.request('/progress/history.php', 'POST', d); },
    deleteSession(id)           { return this.request('/progress/history.php?id=' + id, 'DELETE'); },

    // ── Parent Portal ────────────────────────────────────────────
    linkChild(child_email)         { return this.request('/parents/link_child.php', 'POST', { child_email }); },
    getChildren()                  { return this.request('/parents/link_child.php'); },
    getChildOverview(child_id)     { return this.request('/parents/overview.php?child_id=' + child_id); },
    sendMessage(child_id, message) { return this.request('/parents/messages.php', 'POST', { child_id, message }); },
    getMessages(child_id)          { return this.request('/parents/messages.php?child_id=' + child_id); },
    getPrivacy()                   { return this.request('/parents/privacy.php'); },
    savePrivacy(d)                 { return this.request('/parents/privacy.php', 'PUT', d); },

    // ── Rewards ──────────────────────────────────────────────────
    getRewards()             { return this.request('/rewards/store.php'); },
    addReward(d)             { return this.request('/rewards/store.php', 'POST', d); },
    removeReward(id)         { return this.request('/rewards/store.php?id=' + id, 'DELETE'); },
    redeemReward(reward_id)  { return this.request('/rewards/redeem.php', 'POST', { reward_id }); },
    getRedemptions()         { return this.request('/rewards/redeem.php'); },

    // ── Chatbot (Groq API via Backend) ──────────────────────────
    async sendMessage(message, conversationHistory = []) {
        try {
            const response = await fetch(API_BASE + '/chatbot/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    message: message,
                    history: conversationHistory
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Chatbot request failed');
            }

            return {
                success: true,
                reply: data.reply,
                usage: data.usage
            };
        } catch (error) {
            return {
                success: false,
                error: error.message
            };
        }
    }
};

// ── Auth guard ── add this snippet to every protected page ──────
// (function () { if (!StudIQ.isLoggedIn()) window.location.href = 'login.html'; })();
