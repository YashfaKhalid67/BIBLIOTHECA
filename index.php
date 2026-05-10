<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliotheca — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-landing">
    <div class="bg-orbs"></div>
    <div class="floating-books" id="floatBooks"></div>

    <div class="main-card">
        <div class="brand">
            <div class="logo-mark">
                <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </div>
            <h1>Bibliotheca</h1>
            <div class="subtitle">Library Management System</div>
        </div>

        <div class="divider">
            <div class="divider-line"></div>
            <span class="divider-text">Welcome</span>
            <div class="divider-line"></div>
        </div>

        <div class="role-heading">How would you like to sign in?</div>

        <div class="role-grid">
            <a href="login_admin.php" class="role-card admin">
                <div class="role-icon-wrap">
                    <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </div>
                <div class="role-label">Admin</div>
                <div class="role-desc">Manage books, users &amp; borrowings</div>
            </a>
            <a href="login_reader.php" class="role-card client">
                <div class="role-icon-wrap">
                    <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                </div>
                <div class="role-label">Reader</div>
                <div class="role-desc">Browse books &amp; track your loans</div>
            </a>
        </div>

        <div class="footer-note">
            Est. 2024 &mdash; Your gateway to knowledge
        </div>
    </div>

    <script>
        const colors = ['#e8b4c0','#b5a8d6','#a8c5a0','#9ec5d6','#c4a0b8','#f0c4a8','#ddd8f0','#d6ebd2'];
        const container = document.getElementById('floatBooks');
        for (let i = 0; i < 18; i++) {
            const book = document.createElement('div');
            book.className = 'float-book';
            book.style.cssText = `
                left: ${Math.random() * 100}%;
                height: ${40 + Math.random() * 60}px;
                background: ${colors[Math.floor(Math.random() * colors.length)]};
                animation-duration: ${8 + Math.random() * 12}s;
                animation-delay: ${-Math.random() * 20}s;
            `;
            container.appendChild(book);
        }
    </script>
</body>
</html>
