# 🥗 Food Donation Management System

Empowering communities to reduce food waste and feed those in need. **FoodShare** connects surplus food from donors with NGOs and dedicated volunteers to ensure no meal goes to waste.

## 📸 Screenshots

<div align="center">
  <h3>Admin Dashboard</h3>
  <img src="screenshot/admin_dashboard.png" width="800px" alt="Admin Dashboard">
  
  <h3>NGO Panel</h3>
  <img src="screenshot/ngo_dashboard.png" width="800px" alt="NGO Dashboard">
  
  <h3>Donor Panel</h3>
  <img src="screenshot/donor_dashboard.png" width="800px" alt="Donor Dashboard">

  <h3>Volunteer Dashboard</h3>
  <img src="screenshot/volunteer_dashboard.png" width="800px" alt="Volunteer Dashboard">
  
  <h3>Registration Page</h3>
  <img src="screenshot/registration_page.png" width="500px" alt="Registration Page">
</div>

## 🌟 Features

- **Multi-Role System:** Tailored dashboards for Donors, NGOs, Volunteers, and Admins.
- **Easy Donations:** Donors can list surplus food with pickup addresses in seconds.
- **Smart Logistics:** NGOs can verify donations and assign local volunteers for pickup.
- **Real-time Tracking:** Track the status of a donation from "Pending" to "Delivered".
- **Secure Authentication:** Password hashing and role-based access control.
- **Responsive Design:** A premium, modern UI that works on all devices.

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3 (Vanilla), Font-Awesome, Google Fonts (Poppins & Montserrat).
- **Backend:** PHP (Native).
- **Database:** MySQL.
- **Environment:** XAMPP / Apache.

## 🚀 Installation & Setup

1. **Clone the project:**
   ```bash
   git clone https://github.com/nandininairpanakal/Food-Donation-Management-System.git
   ```

2. **Database Setup:**
   - Open **phpMyAdmin**.
   - Create a new database named `donation`.
   - Import the provided SQL file (if available) or create the necessary tables.

3. **Configuration:**
   - Locate `config.example.php` in the root directory.
   - Rename it to `config.php`.
   - Update your database credentials:
     ```php
     define('DB_SERVER', 'localhost');
     define('DB_USERNAME', 'root');
     define('DB_PASSWORD', 'your_password');
     define('DB_NAME', 'donation');
     ```

4. **Run the Project:**
   - Move the folder to your XAMPP `htdocs` directory.
   - Start Apache and MySQL in XAMPP.
   - Visit `http://localhost/food2` in your browser.

## 🤝 Contributing

Contributions are what make the open-source community such an amazing place to learn, inspire, and create. Any contributions you make are **greatly appreciated**.

1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

Distributed under the MIT License. See `LICENSE` for more information.

---
<div align="center">
  Made with ❤️ for a better world.
</div>
