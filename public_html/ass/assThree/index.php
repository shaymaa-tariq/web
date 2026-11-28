<?php

session_start();
require_once 'header.inc.php';
?>

<main>
    <h2>Assignment 3 — CSS Styling (Palestinian Souvenir Store)</h2>
    <p>
        COMP 334 — Web Application and Technologies, Second Semester 2025/2026.
        Student ID: 1222002
    </p>
    <p>
        <a href="products.php" class="btn btn-primary">Go to the Palestinian Souvenir Store</a>
    </p>

    <section>
        <h3>Test Account Credentials</h3>
        <p>Use the following credentials to test the application:</p>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Role</th>
                    <th>Name</th>
                    <th>Email (Username)</th>
                    <th>Password</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Customer</td>
                    <td>Rania Khalil</td>
                    <td>customer1@test.com</td>
                    <td>123456</td>
                </tr>
                <tr>
                    <td>Customer</td>
                    <td>Yusuf Mansour</td>
                    <td>customer2@test.com</td>
                    <td>123456</td>
                </tr>
                <tr>
                    <td>Employee</td>
                    <td>Shayma Barakat</td>
                    <td>employee1@test.com</td>
                    <td>123456</td>
                </tr>
            </tbody>
        </table>
    </section>

    <section>
        <h3>Database Information</h3>
        <p>Database name: <strong>web1222002_souvenirStore</strong></p>
        <p>SQL dump file: <strong>students_1222002.sql</strong></p>
    </section>

    <section>
        <h3>Application Pages</h3>
        <ul>
            <li><a href="products.php">Products — Main product listing with search, sort, pagination</a></li>
            <li><a href="register.php">Register — Create a new account</a></li>
            <li><a href="login.php">Login — Sign in to your account</a></li>
            <li><a href="basket.php">Basket — Shopping basket</a></li>
            <li><a href="checkout.php">Checkout — Place an order</a></li>
            <li><a href="contact.php">Contact Us</a></li>
        </ul>
    </section>
</main>

<?php require_once 'footer.inc.php'; ?>
