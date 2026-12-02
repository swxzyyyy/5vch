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
