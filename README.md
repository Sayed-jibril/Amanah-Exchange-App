<div align="center">

# Amanah Exchange
### Multi-Currency Exchange, Reconciliation & Operations Platform

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![PWA](https://img.shields.io/badge/PWA-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white)

</div>

---

### Overview

**Amanah Exchange** models the complete operational workflow of a multi-currency exchange service. Customers can register, submit exchange requests, upload payment receipts, and track transactions, while administrators manage live exchange rates, bank statement reconciliation, reporting, notifications, RBAC permissions, 2FA security, and full audit logs.

---

### Architecture

<div align="center">
  <img src="./assets/architecture.svg?v=2" alt="Amanah Exchange Architecture" width="100%" />
</div>

---

### Repository Structure

```text
Amanah-Exchange-App/
├── index.php            # Main application entrypoint
├── install.php          # Guided environment & database setup
├── admin/               # Administrative console, rates, reconciliation & audit UI
├── api/                 # REST API endpoints
├── exchange-system/     # Core currency exchange workflows
├── Database/            # SQL schemas and migrations
├── includes/ & config/  # Shared PDO helpers, security controls, 2FA & PHPMailer
├── assets/              # Frontend styles, scripts, and Chart.js visualizations
└── docs/                # System documentation
```

---

### Security & Engineering Highlights

- **Access Control:** Role-Based Access Control (RBAC), Two-Factor Authentication (2FA), and PDO prepared statements.
- **Financial Integrity:** Automated bank statement processing, transaction reconciliation, and immutable audit trails.
- **Quality Assurance:** Configured with `composer.json` support for PHPUnit and PHPStan static analysis.
