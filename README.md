# What is 5vch 

A **lightweight** open-source forum website. Data is currently stored in the browser locally, so it runs without a backend for now. A **Python backend with a real database is planned**.

---

## Introduction

5vch is a minimalist-style forum. It currently uses *localStorage* as its data store — login, posting, replying, liking, and settings all happen inside the browser.

There is **no API yet**, but the data layer (`db.js`) is written with method names that match a future backend, so switching to a real API later will be straightforward.

---

## Features

- *User registration and login*, with support for **anonymous replies**
- *Posting and nested replies*, replies support Markdown
- *Likes on posts and replies*
- *Board browsing by category*, hot posts on the homepage
- *User profile*: topics, replies, likes, follow stats
- *User settings*: display toggles, import/export, reset to defaults
- *Chinese / English language switch*
- All settings are **saved locally and automatically**

---

## Tech Stack

Front-end is pure **HTML + CSS + JavaScript**. No framework, no build step.

The data layer is `db.js`, which currently simulates a database with *localStorage*. Its method names match the planned backend API, making it easy to swap in a real API later.

Static data (boards, categories) lives in `data.js`.

**Backend plan:** the database and API will be implemented in **Python**, replacing the current local storage layer.

---

## Quick Start

1. Download or clone this project
2. Open `index.html` in your browser

There are no accounts on first use. Go to the **Register** page to create one, or run this in the browser console:

DB.register('admin', '123456')


Then log in with `admin / 123456`.

---

## File Overview

- *index.html* homepage
- *login.html* login
- *register.html* register
- *post_detail.html* post detail and replies
- *user.html* user profile
- *options.html* user settings
- *board.html* board list
- *db.js* local data layer
- *data.js* static board and category data

---

## About the Data

Data is currently stored in the browser's *localStorage*. **Clearing browser data will erase everything.**

Data is **not shared** across browsers or devices yet. Multi-device sync will come with the **Python backend**.

---

## Roadmap

- Add a real **Python API and database**
- Support **multi-device sync**
- Attachment uploads
- More complete permission management

---

## Contributing

This project is still early, and any kind of contribution is welcome.

You can **Fork** it and change the style or features to your liking; a **Star** is also much appreciated.

Have an idea or a question? Feel free to open an Issue or submit a Pull Request.

---

## License

This project is for learning and exchange purposes only.

---

*5vch © 2026*
