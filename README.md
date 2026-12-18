<<<<<<< HEAD
# GT-AI-Pro
AI-Powered Smart Chatbot using PHP, MySQL 
=======
# GT-AI Pro — AI Chatbot & Personal Assistant

GT-AI is a PHP and MySQL web application that provides an AI chat interface with assistant-style tools. It is designed to run locally with XAMPP and uses the Google Gemini API for AI features.

## Features

- User registration, login, and session-based authentication
- AI chat with streaming responses
- Conversation history and chat management
- Google Search-assisted responses
- AI image-generation integration
- Voice-related chat endpoints and browser-side voice features
- Tasks, notes, and calendar-event features
- Admin area for user and analytics views
- Responsive interface for desktop and mobile screens

## Tech stack

- PHP
- MySQL
- HTML, CSS, JavaScript
- Google Gemini API
- XAMPP (local development)

## Run locally with XAMPP

1. Install and start **Apache** and **MySQL** in XAMPP.
2. Copy this `GT-AI` folder into `C:\xampp\htdocs\`.
3. Create a MySQL database named `gt_ai` in phpMyAdmin.
4. Import `database/database.sql` into the `gt_ai` database if the SQL file is provided for your version. Some application tables are also created automatically by the application.
5. Copy `.env.example` to a new file named `.env` in the project root.
6. Edit `.env` locally and add your own Gemini API key and database credentials:

   ```dotenv
   GEMINI_API_KEY=your_gemini_api_key_here
   GEMINI_MODEL=gemini-3.5-flash-lite

   DB_HOST=localhost
   DB_NAME=gt_ai
   DB_USER=root
   DB_PASS=
   ```

7. Open `http://localhost/GT-AI/` in your browser.

## Configuration and security

- **Never commit `.env` or paste API keys, passwords, or other credentials into public source files.** The `.gitignore` file excludes `.env`.
- `.env.example` is a safe template. Put real credentials only in your local `.env` file.
- `config/secrets.php` is application code that reads `.env`; it is intentionally kept in the repository and does not contain the API key itself.
- For a public deployment, use HTTPS, secure database credentials, and production-grade PHP configuration. Review upload handling and access controls before deploying.

## Project structure

```text
GT-AI/
├── admin/          # Admin pages and access guard
├── api/            # Chat, search, voice, upload, and data endpoints
├── auth/           # Authentication and profile handlers
├── config/         # Application, database, and AI configuration
├── database/       # Database SQL setup
├── includes/       # Shared layout and helper files
├── public/         # Web entry points and frontend assets
├── .env.example   # Safe environment-variable template
├── .gitignore     # Excludes local secrets and generated files
└── README.md
```

## Developer

Personal web development project.
>>>>>>> a36cf46 (Initial GT AI project upload)
