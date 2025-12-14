# Developer Assessment Submission

Thank you for taking the time to review my assessment submission. I've prepared this guide to streamline the setup process for the Laravel backend and Vue.js frontend evaluation.

## Prerequisites

-   **PHP** 8.2+
-   **Composer**
-   **Node.js** 20+
-   **MySQL**

## Backend Setup (Laravel)

1.  **Install Dependencies:**
    ```bash
    cd backend
    composer install
    ```

2.  **Environment Configuration:**
    Copy the example file and update the **critical configuration** below (Database & Pusher credentials):
    ```bash
    cp .env.example .env
    ```

    **Key `.env` variables to configure:**
    ```ini
    APP_URL=http://virgosoft.test

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=exchange_assessment
    DB_USERNAME=root
    DB_PASSWORD=

    BROADCAST_CONNECTION=pusher

    # Real-time updates
    PUSHER_APP_ID=YOUR_ID
    PUSHER_APP_KEY=YOUR_KEY
    PUSHER_APP_SECRET=YOUR_SECRET
    PUSHER_APP_CLUSTER=YOUR_CLUSTER
    ```

3.  **Initialization:**
    ```bash
    php artisan key:generate
    php artisan migrate
    php artisan serve
    ```

## Frontend Setup (Vue.js)

1.  **Install Dependencies:**
    ```bash
    cd frontend
    npm install
    ```

2.  **Environment Configuration:**
    Create a `.env` file in the `frontend` directory. Ensure the API base matches your backend URL and Pusher keys match the backend:

    ```ini
    VITE_API_BASE=http://virgosoft.test/api
    
    VITE_PUSHER_KEY=YOUR_KEY
    VITE_PUSHER_CLUSTER=YOUR_CLUSTER
    ```
    *(If serving Laravel on default localhost, use `VITE_API_BASE=http://127.0.0.1:8000/api`)*

3.  **Run Application:**
    ```bash
    npm run dev
    ```

---

The application implements the full assessment requirements, including atomic balance locking, 1.5% buyer-side commission, and real-time order matching. I look forward to your feedback.
