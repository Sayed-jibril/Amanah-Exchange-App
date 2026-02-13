# Administrator Guide

## Dashboard Overview

### Key Metrics

- **Today's Volume**: Total SEK transactions today
- **Pending Count**: Transactions awaiting approval
- **Total Volume**: All-time transaction volume
- **User Count**: Registered users + pending approvals
- **Current Rate**: Active exchange rate
- **Match Rate**: Reconciliation success rate

### Quick Actions

- Approve pending users
- Update exchange rates
- Upload bank statements
- Generate reports
- System settings

## User Management

### Approving Users

1. Navigate to Admin → Users
2. Filter by "Pending" status
3. Review user information
4. Click "Approve" to activate
5. Optional: Add admin note

### Managing Users

| Action   | Description                           |
| -------- | ------------------------------------- |
| View     | See complete user profile and history |
| Edit     | Update user information, role, status |
| Suspend  | Temporarily disable account           |
| Activate | Re-enable suspended account           |
| Delete   | Permanently remove user (soft delete) |

### User Roles

**Admin**: Full system access

- User management
- Rate management
- Transaction approval
- Reconciliation
- Reports
- System settings

**User**: Standard access

- Create transactions
- Upload receipts
- View history
- Profile management

## Transaction Management

### Approving Transactions

1. Navigate to Admin → Transactions
2. Filter by "Pending" status
3. Review transaction details
4. Verify receipt (if uploaded)
5. Click "Approve" or "Reject"
6. Add admin note (required for rejection)

### Bulk Actions

- Select multiple transactions
- Bulk approve
- Bulk reject
- Export selected to CSV

### Transaction Filters

- Status (All/Pending/Paid/Rejected)
- Date range
- User
- Amount range
- Reference code
- Bank name

## Exchange Rate Management

### Updating Rates

1. Navigate to Admin → Rates
2. View current rate and history
3. Enter new rate (1 SEK = ? TRY)
4. Optional: Change currency pair
5. Click "Update Exchange Rate"
6. System logs who changed and when

### Rate History

- View complete rate change history
- See who made each change
- Track rate trends over time
- Export rate data to CSV
- Visual chart of 30-day trend

## Bank Reconciliation

### Uploading Statements

1. Navigate to Admin → Reconcile
2. Click upload area or drag file
3. Select CSV or PDF file
4. Click "Upload & Process"
5. System automatically:
   - Parses file
   - Extracts transactions
   - Matches with pending transactions
   - Updates matched transactions to "paid"

### Manual Matching

For unmatched transactions:

1. Go to "Unmatched Transactions"
2. Click "Manual Match"
3. Search for matching transaction
4. Verify amount and reference
5. Click "Match"
6. System updates both records

### Statement View

- See all uploaded statements
- View matched/unmatched counts
- Download original files
- Reprocess failed matches
- Audit trail of all matches

## Reports & Analytics

### Available Reports

| Report Type    | Description                         | Use Case              |
| -------------- | ----------------------------------- | --------------------- |
| Transaction    | Daily breakdown of all transactions | Volume analysis       |
| Revenue        | Monthly revenue in SEK/TRY          | Financial reporting   |
| Users          | New user registrations and activity | Growth tracking       |
| Reconciliation | Matching success rates              | Efficiency monitoring |

### Generating Reports

1. Navigate to Admin → Reports
2. Select report type
3. Choose date range
4. Apply filters
5. Generate report
6. Export as:
   - HTML (view in browser)
   - CSV (Excel compatible)
   - PDF (print ready)

### Report Features

- Summary statistics
- Charts and graphs
- Data tables
- Export functionality
- Print optimized
- Scheduled reports (coming soon)

## System Settings

### General Settings

| Setting            | Description                             |
| ------------------ | --------------------------------------- |
| Site Name          | Application name displayed              |
| Contact Email      | Support email address                   |
| Contact Phone      | Support phone number                    |
| Transaction Prefix | Reference code prefix (default: S2T)    |
| Auto-approve Users | Automatically approve new registrations |

### Transaction Limits

| Setting        | Description                        |
| -------------- | ---------------------------------- |
| Minimum Amount | Smallest allowed transaction (SEK) |
| Maximum Amount | Largest allowed transaction (SEK)  |

### PWA Settings

| Setting          | Description                        |
| ---------------- | ---------------------------------- |
| PWA Enabled      | Enable/disable Progressive Web App |
| Theme Color      | Primary color for PWA              |
| Background Color | PWA splash screen color            |

### Maintenance Mode

Enable maintenance mode to:

- Perform system updates
- Restore backups
- Prevent user access during maintenance
- Admins can still access

## Audit Logs

### Viewing Audit Logs

1. Navigate to Admin → Audit Logs
2. View complete history of:
   - User actions (login, logout, profile changes)
   - Admin actions (user approvals, rate changes)
   - System events (backups, restores)
   - Transaction status changes

### Audit Filters

- User
- Action type
- Entity type
- Date range
- IP address

### Export Audit Logs

- Export to CSV for compliance
- Print audit reports
- Search within logs
- Filter by specific events

## Backup & Restore

### Creating Backups

1. Navigate to Admin → Backup
2. Choose backup type:
   - **Full Backup**: Complete database with all data
   - **Structure Only**: Schema without data
   - **Custom**: Select specific tables
3. Click "Create Backup"
4. System saves to `/backups/` directory

### Automatic Backups

Configure in Settings:

- Frequency: Daily/Weekly/Monthly
- Time: Scheduled hour
- Retention: Days to keep backups
- Destination: Local/Cloud (coming soon)

### Restoring Backups

⚠️ **Warning**: Restore overwrites current database

1. Navigate to Admin → Restore
2. Select backup file
3. Preview backup contents
4. Enable maintenance mode (recommended)
5. Type "RESTORE" to confirm
6. Click "Restore Database"

## Notifications

### System Notifications

- New user registrations
- Pending transactions
- Unmatched bank transactions
- Backup completion/failure
- Rate change requests
- System errors

### Managing Notifications

- View all system notifications
- Mark as read/unread
- Delete notifications
- Filter by type
- Email alerts (configurable)

## Performance Monitoring

### Key Metrics to Monitor

- Response time
- Database query performance
- File upload sizes
- Concurrent users
- Reconciliation success rate
- Error logs

### Optimization Tips

1. Enable caching for frequently accessed data
2. Schedule backups during low-traffic hours
3. Archive old transactions quarterly
4. Monitor disk space for uploads
5. Regular database optimization

## Security Best Practices

### Admin Account Security

✅ Use strong passwords (minimum 12 characters)
✅ Enable 2FA for admin accounts
✅ Regularly review active sessions
✅ Logout when not actively managing
✅ Never share admin credentials

### System Security

✅ Keep PHP and MySQL updated
✅ Regular security audits
✅ Monitor failed login attempts
✅ Review audit logs weekly
✅ Secure file permissions (755 for dirs, 644 for files)

### Data Protection

✅ Regular encrypted backups
✅ Secure file upload directory
✅ HTTPS enforced
✅ SQL injection prevention
✅ XSS protection enabled

## Troubleshooting Guide

### Common Admin Issues

**Cannot approve user?**

- Check user status is "pending"
- Verify email is verified
- Check database connection

**Rate update fails?**

- Ensure rate > 0
- Check permissions
- View error logs

**Reconciliation issues?**

- Verify CSV format matches expected columns
- Check file encoding (UTF-8)
- Reference code format must match: S2T-YYYYMMDD-######
- Amounts must match exactly

**Report generation slow?**

- Reduce date range
- Export as CSV instead of PDF
- Check server resources
- Schedule large reports during off-peak

## Quick Reference

### Keyboard Shortcuts

| Shortcut | Action         |
| -------- | -------------- |
| `D`      | Dashboard      |
| `U`      | Users          |
| `T`      | Transactions   |
| `R`      | Rates          |
| `C`      | Reconciliation |
| `P`      | Reports        |
| `S`      | Settings       |
| `L`      | Audit Logs     |
| `B`      | Backup         |
| `/`      | Search         |

### Status Indicators

| Status    | Color  | Meaning              |
| --------- | ------ | -------------------- |
| Active    | Green  | Account active       |
| Pending   | Yellow | Awaiting approval    |
| Suspended | Red    | Account disabled     |
| Paid      | Green  | Transaction complete |
| Rejected  | Red    | Transaction declined |

### Email Templates

System uses templates for:

- Welcome email
- Password reset
- Transaction approved
- Transaction rejected
- Rate alert triggered
- Account suspended

## Support Escalation

**Level 1**: Admin troubleshooting

- Common issues
- User questions
- Transaction problems

**Level 2**: System administrator

- Server issues
- Database problems
- Performance issues

**Level 3**: Development team

- Bug reports
- Feature requests
- Security vulnerabilities

Contact: admin-support@exchange.com
