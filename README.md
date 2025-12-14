# Developer Assessment Submission

Thank you for taking the time to review my submission. I have put together this guide to help you set up the project and understand the decisions I made while building it.

## Prerequisites

-   **PHP** 8.2 or higher
-   **Composer**
-   **Node.js** 20 or higher
-   **MySQL**

## Backend Setup (Laravel)

1.  **Install Dependencies**
    First, navigate to the backend folder and install the PHP packages.
    ```bash
    cd backend
    composer install
    ```

2.  **Environment Configuration**
    Copy the example file to create your local declaration.
    ```bash
    cp .env.example .env
    ```

    You will need to update a few key variables in the `.env` file to match your local setup, specifically for the database and Pusher.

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

3.  **Initialization**
    Generate the application key, run the database migrations, and start the server.
    ```bash
    php artisan key:generate
    php artisan migrate
    php artisan serve
    ```

## Frontend Setup (Vue.js)

1.  **Install Dependencies**
    In a new terminal window, navigate to the frontend folder and install the JavaScript packages.
    ```bash
    cd frontend
    npm install
    ```

2.  **Environment Configuration**
    Create a new `.env` file in the `frontend` directory. It is important that the API base matches your running backend URL, and the Pusher keys match what you set in the backend.

    ```ini
    VITE_API_BASE=http://virgosoft.test/api
    
    VITE_PUSHER_KEY=YOUR_KEY
    VITE_PUSHER_CLUSTER=YOUR_CLUSTER
    ```
    *If you are serving Laravel on the default localhost port, use `http://127.0.0.1:8000/api` for the base URL.*

3.  **Run Application**
    Start the Vite development server.
    ```bash
    npm run dev
    ```

---

## System Architecture and Logic

### Authentication Flow
- **Login**: The `/api/login` endpoint issues a specific access token via Laravel Sanctum.
- **Storage**: We store the Bearer token securely in `localStorage`.
- **Usage**: This token is attached to every subsequent API request and is also used to authenticate the private broadcasting channels.

### Order Matching Logic

**1. Order Placement**
- **BUY**: We validate that the user has enough USD balance to cover the amount, price, and the fee. The full amount is deducted immediately and moved to a locked state on the order.
- **SELL**: We validate that the user has enough of the asset. The asset is moved from their available balance to a locked balance.

**2. Matching Rules**
- **BUY Order**: This matches the first available SELL order where the sell price is less than or equal to the buy price, and the amounts are exactly equal.
- **SELL Order**: This matches the first available BUY order where the buy price is greater than or equal to the sell price, and the amounts are exactly equal.
- **Policy**: As per the requirements, no partial fills are implemented.

**3. Fees**
- **Rate**: 1.5% of the total USD volume.
- **Payer**: The fee is always charged to the buyer for consistency.
- **Example**: If purchasing 0.01 BTC at 95,000 USD, the volume is 950 USD. The fee is 14.25 USD, making the total cost to the buyer 964.25 USD.

### Real-Time Updates
- **Event**: An `OrderMatched` event is broadcast whenever a match occurs.
- **Channels**: These are delivered privately to both the buyer and the seller.
- **Frontend Behavior**: The frontend shows a toast notification and immediately refetches the balances and orders from the API. We treat events as notifications rather than the single source of truth to ensure data consistency.

---

## Manual Test Scenario

To verify the system end-to-end, you can try the following:

1.  **Login as Bob**
    Place a SELL order for 0.01 BTC at 95,000 USD.
2.  **Login as Alice** (in a separate window)
    Place a BUY order for 0.01 BTC at 95,000 USD.
3.  **Observation**
    You will see the orders fill instantly. Alice will see her USD balance decrease and BTC increase, while Bob sees the opposite. Both users will receive a trade notification instantly.

---

## Evaluation Focus

I focused on demonstrating a few key technical areas in this project:

-   **Atomic Balance Updates**: Using trusted database transactions to ensure integrity.
-   **Row-Level Locking**: Using standard locking mechanisms to prevent double-spending.
-   **Escrow and Asset Locking**: Ensuring funds are strictly reserved before an order is opened.
-   **Deterministic Matching**: Using strict ordering and pricing rules.
-   **Real-Time UI Consistency**: Providing an immediate feedback loop for users.

## Notes for Reviewers
-   **Routing**: The routing configuration for Laravel 11 is located in `bootstrap/app.php`.
-   **Precision**: I used decimal types exclusively for financial safety.
-   **Scalability**: The matching logic is dispatched via a queued job to keep the API responsive.

## Final Thoughts
This project prioritizes correctness and safety. Every decision, from the database locking to the escrow system, reflects the design principles required for a reliable financial system.
