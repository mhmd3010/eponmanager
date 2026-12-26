<div align="center">
  <a href="https://github.com/Safouene1/support-palestine-banner/blob/master/Markdown-pages/Support.md">
    <img src="https://raw.githubusercontent.com/Safouene1/support-palestine-banner/master/StandWithPalestine.svg" alt="StandWithPalestine">
  </a>
</div>

<h1 align="center">Simple OLT</h1>

<p align="center">
  <strong>OLT &amp; ONU Management Plugin for PHPNuxBill Legacy</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP Version">
  <img src="https://img.shields.io/badge/PHPNuxBill-Legacy-3B82F6?style=flat-square" alt="PHPNuxBill">
  <img src="https://img.shields.io/badge/Database-MariaDB%20%7C%20MySQL-4479A1?style=flat-square&logo=mariadb&logoColor=white" alt="Database">
  <img src="https://img.shields.io/badge/License-MIT-FF6655?style=flat-square" alt="License">
</p>


## Features

- **Dashboard:** ONU totals, OLT status, critical alerts, and **Info** modal with per-PON counts.
- **Instant Search:** Search button on every page for ONU MAC, router MAC, or description.
- **ONU Detail:** Live optical signal, VLAN, connected devices (MAC + VLAN), edit description, change VLAN (with typed confirmation), clear MAC, and reboot ONU.
- **Ports:** Live inline-SVG faceplate for PON and uplink/SFP ports with inline details, live refresh, and traffic history chart (`24h / 7d / 30d`).
- **VLANs:** Pull VLANs directly from the OLT (`show vlan`).
- **Alerts & Telegram:** Transition-based offline/online alerts for OLTs and ports with Telegram notifications via PHPNuxBill.

---

## Compatibility

Built and tested on **VSOL** OLTs, and supports other architectures (**EPON, GPON, XPON, etc.**) that use a **Cisco IOS-style command interface** (Telnet).

---

## Install

Install from the **official Plugin Manager** in PHPNuxBill, or download the release **ZIP** and upload it in **Plugin Manager**.

Tables are created automatically when you open the plugin. Copy the cron command from **Simple OLT → Settings**.

---

## Support

[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/mhmd_3010)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/mhmd3010)
