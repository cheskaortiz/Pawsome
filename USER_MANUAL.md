# Pawsome User Manual

Pawsome is a web-based pet grooming appointment and records management system. It provides a public website, a customer portal, a staff grooming portal, and an administration portal.

## 1. Before Using Pawsome

### System access

- Use a current browser such as Chrome, Edge, or Firefox.
- Pawsome is designed for both desktop and mobile screens.
- Keep a stable internet connection while booking or saving records.
- Do not share account passwords or expose administrator credentials.

### Default application areas

| Area | Address | Who uses it |
|---|---|---|
| Public website | `index.php` | Visitors and customers |
| Log in | `customer/login.php` | Customers, staff, and administrators |
| Register | `customer/register.php` | New customers |
| Customer portal | `customer/dashboard.php` | Customers |
| Staff portal | `staff/dashboard.php` | Active groomers/staff |
| Admin portal | `admin/dashboard.php` | Administrators |

All portal pages require an active account with the correct role. Logging in as the wrong role redirects or blocks access to the relevant area.

## 2. Public Website

The public home page provides general information and links for using Pawsome.

### Browse and search services

1. Open the Pawsome home page.
2. Use the service search field near the top of the page.
3. Select a service category or type a service name.
4. Review the About, Services, Booking, and Prices sections.
5. Open **Log In** or **Register** to enter or create a customer account.

The public service page may show unavailable or changing prices. Available services and the final price are checked again during booking.

## 3. Accounts

### Register a customer account

1. Open **Register**.
2. Enter:
   - First name
   - Last name
   - Email address
   - Username
   - Phone number
   - Password
   - Password confirmation
3. Passwords must be at least 8 characters.
4. Confirm that the password fields match.
5. Select **Create account**.

Email addresses and usernames must be unique. If registration fails, review the displayed message and change the conflicting value.

### Log in

1. Open **Log In**.
2. Enter your username or email and password.
3. Use **Show** or **Hide** to review the password field if needed.
4. Select **Log In**.

Pawsome sends you to the dashboard for your account role. If the account is inactive, the credentials are invalid, or a staff account is no longer linked to an active staff profile, access may be denied.

### Log out

Open **Logout** in the sidebar or account menu and confirm the logout action. Logging out ends the browser session.

### Update a profile

Customer users can open **Profile & Settings**, then **My Profile** to change account details. Customer users can open **Settings** to manage portal preferences such as the theme.

Staff users can open **My Profile** in the staff sidebar to update permitted personal information.

Administrators can open **Profile & Settings** for administrator profile and system settings.

## 4. Customer Guide

### 4.1 Customer dashboard

The dashboard summarizes:

- Your recently registered pets
- Your upcoming appointments
- Shortcuts to **My Pets** and **Appointments**
- A **Book Now** button

Use the customer sidebar to open:

- Home
- My Pets
- Appointments
- My Reviews
- Pricelist
- Profile & Settings

The notification bell shows appointment and account updates. The theme button switches between light and dark display modes.

### 4.2 Add or manage pet profiles

Before booking, add at least one pet profile.

1. Open **My Pets**.
2. Select **Add a Pet**.
3. Enter the pet name, species, and required size information.
   - Dogs require a breed size: Small, Medium, Large, or Giant.
   - Cats and other small animals do not require a dog size.
4. Add optional breed, birthday, gender, color/markings, weight, and grooming notes.
5. Upload an optional pet photo and vaccination proof.
6. Select **Add Pet**.

To edit a profile, open **My Pets**, select **Edit details**, change the fields, and save.

Pet photo and vaccination proof uploads must meet the application's upload rules and supported file types. Keep each upload under the configured size limit.

To delete a pet, open **My Pets** and use **Delete**. Deletion may be blocked if the pet is referenced by appointments or records.

### 4.3 Book an appointment

Appointments use a four-step process.

#### Step 1: Select a pet

1. Open **Book Now**.
2. If no pet exists, select **Add a Pet** first.
3. Select the pet that will receive grooming.
4. Continue to service selection.

Changing pets clears incompatible service selections and later booking choices.

#### Step 2: Select a grooming service

1. Review the services compatible with the selected pet's species and size.
2. Use service categories to narrow the list.
3. Use **Read More** or **Read Less** to review descriptions.
4. Select one service.
5. Continue to date and time selection.

Unavailable services cannot be selected. Service eligibility and price are checked again before the booking is saved.

#### Step 3: Select date and time

1. Select an open date.
2. Pawsome generally operates Monday through Saturday, 9:00 AM–5:00 PM, with a noon–1:00 PM lunch break.
3. Sundays and unavailable dates are disabled.
4. Select an available morning or afternoon time.
5. The system checks whether the slot remains available.
6. Continue to customer information.

Available times depend on the selected service duration and existing appointments.

#### Step 4: Review customer and booking information

1. Verify the first name, last name, email, and contact number shown from the account.
2. Update the account profile first if required contact information is missing.
3. Add optional notes for the grooming team, up to 2,000 characters.
4. Select **Continue to review**.
5. Review the pet, service, date, time, customer details, price, and notes.
6. Select **Book Appointment**.

Do not refresh or submit the confirmation twice. Pawsome prevents duplicate submission and rechecks the selected slot before creating the appointment.

### 4.4 Manage appointments

Open **Appointments** to view all grooming visits.

The appointment list shows:

- Appointment reference number
- Date and time
- Pickup schedule
- Pet
- Grooming service
- Price
- Status
- Available actions

Select an appointment to open its detail page. The detail page shows customer booking notes and an announced pickup date/time when available.

### Appointment statuses

| Status | Meaning |
|---|---|
| Pending | Submitted by a customer; awaiting administrator review |
| Confirmed | Accepted and scheduled |
| In Progress | A staff member marked the grooming as underway |
| Ready for Pickup | Grooming is complete and the pet is ready for pickup |
| Completed | Pickup is complete and the appointment is closed |
| Cancelled | Cancelled before completion and no grooming record was created |
| Rejected | The administrator did not accept the pending request |

### Cancel an appointment

Customers may cancel only appointments in **Pending** or **Confirmed** status, and only while no grooming record exists.

1. Open **Appointments**.
2. Open the appointment menu.
3. Select **Cancel Appointment**.
4. Confirm the action if prompted.

An appointment that has reached **In Progress** or later can no longer be cancelled by the customer.

### Rebook an appointment

For completed, cancelled, or rejected appointments, open the appointment menu and select **Book Again** when available.

Pawsome restores the previous pet and validates the original service against the pet and current availability. If the pet or service is no longer eligible, update the pet profile or choose a replacement service.

### 4.5 Pricelist

Open **Pricelist** to view grooming prices. The page filters available services by species or category where supported. Confirm the displayed price during booking because prices are captured at booking time.

### 4.6 Reviews

Customers can submit a review after an appointment reaches **Completed**.

1. Open **My Reviews**.
2. Under **Appointments to Review**, select the completed appointment.
3. Choose a rating from 1 to 5 stars.
4. Enter feedback of up to 2,000 characters.
5. Submit the review.

New reviews are placed in **Pending** moderation status. An administrator may approve or reject the review. Editing an existing review returns it to Pending approval.

## 5. Staff Guide

Staff accounts access only appointments and records assigned to their staff profile.

### 5.1 Staff dashboard

The dashboard shows:

- Today's appointments
- Upcoming pending or confirmed appointments
- In-progress appointments
- Completed appointments today
- Assigned appointment details

Use **View My Appointments** or the sidebar to open the complete list.

### 5.2 Staff navigation

- **Dashboard**: Daily workload and summary
- **My Appointments**: Assigned appointment list and filters
- **Customers**: Customers with assignments or appointments assigned to the staff member
- **Pets**: Assigned pet profiles and grooming instructions
- **Grooming Records**: Create or update records
- **My Schedule**: Appointment agenda for a selected date range
- **My Profile**: Personal profile details
- **Logout**: End the staff session

### 5.3 Appointment actions

Open **My Appointments**, then **View Details** for an appointment.

Staff can perform only these status changes:

1. **Mark In Progress** when confirmed grooming begins.
2. **Ready for Pickup** when grooming is complete.
3. **Mark Completed** after pickup is confirmed.

Staff cannot confirm or reject pending bookings and cannot assign themselves to appointments. Those actions belong to administrators.

### 5.4 Grooming records

A grooming record can be created when the assigned appointment is **In Progress**, **Ready for Pickup**, or **Completed**, and no record already exists.

To create a record:

1. Open **Grooming Records**.
2. Select **Create Record** or open the appointment action for record creation.
3. Choose the assigned appointment.
4. Confirm that the service was performed.
5. Enter a valid grooming date no later than today.
6. Enter observations and grooming notes.
7. Select **Create record**.

To edit a record:

1. Open **Grooming Records**.
2. Select **Edit** for an owned record.
3. Change the grooming date or notes.
4. Select **Save record**.

Only records linked to appointments assigned to the signed-in staff member can be changed.

### 5.5 Customers and pets

Open **Customers** to search or review customer records within staff scope.

Open **Pets** or a customer detail page to view pet information, grooming instructions, and assigned appointments. Staff must not use a customer's private information for any purpose outside grooming operations.

### 5.6 Schedule

Open **My Schedule** and choose a date range. The schedule provides an appointment agenda, including customer, pet, service, pickup schedule, and status.

## 6. Administrator Guide

### 6.1 Administrator dashboard

The dashboard provides:

- Appointment totals
- Pending appointments
- Customer and pet totals
- Today's appointments
- Pending appointment review actions
- Revenue for completed bookings
- Top services
- Recent reviews
- Team workload
- Appointment status distribution
- Notifications

Use the sidebar or profile menu to navigate.

### 6.2 Manage appointments

Open **Appointments** to search and filter by:

- Reference or customer/pet text
- Appointment status
- Date range
- Newest or oldest sort order

Open an appointment for full details. Administrators can:

- Confirm or reject a pending appointment
- Mark a confirmed appointment in progress
- Mark an in-progress appointment ready for pickup
- Mark a ready appointment completed
- Cancel eligible appointments
- Assign or change staff
- Set pickup date and time
- Add administrator-only notes

Status workflow:

`Pending` → `Confirmed` → `In Progress` → `Ready for Pickup` → `Completed`

An appointment can be:

- `Rejected` directly from `Pending`
- `Cancelled` from `Pending`, `Confirmed`, or `In Progress` if no grooming record exists

Status changes require valid transitions. If another user or process changes the appointment first, reload the page and recheck it.

### 6.3 Customer and pet records

Open **Customers** to view account summaries and open customer details. Customer details include registered pets, appointment history, grooming history, and submitted reviews.

Open **Pets** to browse pet profiles and open individual pet details.

Use these pages for operational reference rather than direct data modification unless a dedicated edit action is provided.

### 6.4 Services and prices

Open **Services & Prices** to:

- Add or edit a service
- Set species and pet size
- Set category
- Set price and price notes
- Set estimated duration
- Set Available or Unavailable status
- Search and filter services

Changing a service does not necessarily rewrite the price stored on an existing appointment. Pawsome uses a booking-time price snapshot for valid completed bookings.

### 6.5 Staff management

Open **Groomers / Staff** to:

- View the staff directory
- Open staff details
- Edit permitted staff information
- Activate or deactivate employment
- Manage permanent pet assignments
- Manage staff assignments for appointments

Deactivation or account removal may affect login access and future assignment. Active staff must have an active staff profile and active user account.

### 6.6 Grooming records

Open **Grooming Records** to view and create administrative grooming record entries.

The records page identifies:

- Record ID
- Appointment
- Pet
- Groomer
- Grooming date
- Notes
- Before/after media or observations where configured

Open a record for detailed appointment, customer, pet, product, and observation information.

### 6.7 Reviews

Open **Reviews** to approve or reject customer submissions and inspect submitted feedback. Approved reviews are public or report-visible according to application moderation rules.

Editing a customer review through the customer account returns it to Pending, requiring renewed moderation.

### 6.8 Reports

Open **Reports** to review:

- Appointment count and status
- Completed service value
- Customer totals
- Average ratings
- Daily, weekly, or monthly trends
- New and returning customers
- Pet totals
- Popular services and categories
- Grooming record count
- Review distribution

Available presets are:

- Today
- This Week
- This Month
- This Year
- Custom Range

For a custom range, enter a start date and an end date. The start date cannot be later than the end date.

Use **Export CSV** when available to download the report data.

Use **Export PDF** to open the print dialog, then choose Save as PDF in the browser print options. Use **Print** for a direct print dialog.

### 6.9 User accounts

Open **User Accounts** to create or edit users.

Account details include:

- First name
- Last name
- Email
- Username
- Phone
- Role: Admin, Customer, or Staff
- Account status

Creating a staff account requires selecting an eligible active staff profile that is not already linked to a user.

For a newly created account, enter an initial password with at least 12 characters. The password and confirmation must match.

Administrators can reset passwords and activate or deactivate accounts. An inactive account cannot sign in.

Administrators cannot change their own role away from administrator. The system also prevents removing the final active administrator.

### 6.10 Activity log

Open **Activity Log** to inspect account and operational actions such as login, appointment changes, grooming records, service changes, reviews, and account updates.

Use **View** or the detail action for structured event information. Filter controls may be available for role or operation.

## 7. Notifications and Themes

### Notifications

Customer and administrator notification panels show relevant actions:

- New bookings
- Appointment status changes
- Cancellations
- Pickup updates
- Submitted or moderated reviews

Open an item to inspect the notification or related appointment. Mark items read or clear them using the controls shown in the notification panel.

If the notification count does not refresh immediately, reload the page.

### Light and dark themes

The customer, staff, and administrator headers include a theme button. Pawsome remembers the selected theme in the browser where supported.

## 8. Troubleshooting

### I cannot log in

- Verify the username/email and password.
- Confirm that Caps Lock is off.
- Make sure the account is Active.
- Staff accounts require an active, linked staff profile.
- Reload the login page after a session-expired message.

### The selected appointment time is no longer available

Another booking may have taken the slot, or the service duration changed. Go back to date and time selection and choose an available slot.

### The service is missing

The pet may have an incompatible species or size, or the service may be unavailable. Update the pet profile and review the available services.

### A dog does not show size-dependent services

Edit the pet profile and select Small, Medium, Large, or Giant under breed size.

### I cannot cancel an appointment

Cancellation is allowed only for Pending or Confirmed appointments with no grooming record. In-progress, ready, completed, rejected, and already cancelled appointments cannot be customer-cancelled.

### I cannot create or edit a grooming record

- The appointment must be assigned to you.
- The appointment must be In Progress, Ready for Pickup, or Completed.
- The record must not already exist for creation.
- Grooming date cannot be in the future.
- Required confirmation and notes fields must meet validation rules.

### Session expired or account access changed

Log in again. Pawsome ends sessions when account status, role, authentication version, or staff employment linkage becomes invalid.

### The database or page cannot load

1. Confirm XAMPP Apache and MySQL services are running.
2. Confirm `config/database.php` contains the correct host, username, password, and database name.
3. Open `test_connection.php` to check the database connection.
4. Confirm required database migrations and tables exist.
5. Review PHP and MySQL logs for the specific error.

Do not run SQL migrations or change database credentials unless you are an authorized administrator or system operator.

## 9. Data and Privacy Guidelines

- Use Pawsome only for legitimate pet grooming operations.
- Verify customer identity before sharing pickup or personal information.
- Do not expose vaccination proof, appointment notes, passwords, or private contact details in screenshots or reports.
- Staff and administrators may access only the records required for assigned work.
- Review account and role changes before using a production system.
- Back up the database and uploaded pet media before major updates.

## 10. Administrator Setup Reference

The following is for an authorized technical operator.

1. Install Pawsome in an Apache/PHP environment such as XAMPP.
2. Start Apache and MySQL.
3. Create or prepare the Pawsome database.
4. Copy `config/database.example.php` to `config/database.php` if a custom configuration is needed.
5. Set the database host, user, password, and database name.
6. Apply the required SQL files in `database/` for the application's schema and migrations.
7. Open `test_connection.php` and confirm database connectivity.
8. Open Pawsome through Apache and register or provision accounts as appropriate.

Database migration order may be significant where one file adds a column or table required by later features. Review each SQL file before applying it to a live database.
