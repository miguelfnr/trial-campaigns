# Campaign Manager — Technical Trial


## Campaign Model - Stats Calculation Using Collection Instead of DB Aggregation

**Problem**  
The `getStatsAttribute` method was calculating campaign statistics by loading all related `CampaignSend` records into memory and filtering them using Laravel collections.

**Why it matters**  
This approach does not scale in production environments. For campaigns with a large number of sends, it can lead to high memory usage and slower response times. Additionally, it violates the requirement to use database-level aggregation for statistics.

**Fix**  
Updated the implementation to use database queries (`count()`) directly on the relationship instead of collection filtering. This ensures that aggregation is performed at the database level, improving performance and aligning with the project requirements.

--- 

## Missing Contact Model and Uncontrolled Status Field

**Problem**  
The `Contact` model was missing from the codebase, despite being required for managing campaign recipients. Additionally, the status of a contact was not defined or constrained, which would allow inconsistent or invalid values.

**Why it matters**  
Contacts are a core entity in the system, and without a proper model, it is not possible to ensure correct relationships with contact lists or maintain data integrity.  
An uncontrolled status field can lead to incorrect campaign targeting, such as sending emails to unsubscribed contacts.

**Fix**  
Created the `Contact` model and defined its relationship with `ContactList`.  
Implemented a strongly typed enum (`ContactStatus`) for the `status` field and added model casting to ensure only valid values are used.

---

## CampaignSend Model - Added Model and Status Control

**Problem**  
Although the `campaign_sends` table already existed in the database, the `CampaignSend` model did not exist, preventing safe handling of status and relationships with `Campaign` and `Contact`.  
The `status` field was not being used in a controlled manner.

**Why it matters**  
Without the model, business logic cannot be encapsulated, and there is no way to enforce status validation. This could lead to duplicate sends or invalid states.

**Fix**  
Created the `CampaignSend` model with relationships to `Campaign` and `Contact`.  
Added a strongly typed enum (`CampaignSendStatus`) for the `status` field and removed it from `$fillable` to prevent mass assignment.  
The model now ensures consistency and validates status values at the application level.

---

## ContactList Model - Missing

**Problem**  
The `ContactList` model was missing from the codebase, although it is necessary to group contacts and associate them with campaigns.

**Why it matters**  
Without this model, it is not possible to organize contacts into lists or associate campaigns with groups of contacts, which is essential for segmented campaign sending logic.

**Fix**  
Created the `ContactList` model with the `name` field.  
Defined a many-to-many relationship with `Contact` using the `contact_contact_list` pivot table and a one-to-many relationship with `Campaign`.  
This ensures domain integrity and supports segmented sending logic.

---

## CampaignService - Campaign Status Update

**Problem**  
Previously, the `dispatch` method set the campaign status to `sending` immediately after creating the sends, without checking if there were actually any pending sends.  
This could result in campaigns being marked as "sending" even when no sends were active.

**Why it matters**  
Maintaining the correct campaign status is critical for reporting, dashboards, and business logic. Incorrect status can cause confusion or errors in dependent processes.

**Fix**  
Added a check for pending sends after dispatching the jobs.  
If there are no pending sends (`pending = 0`), the campaign is automatically updated to `status = sent`.  
This ensures the campaign status accurately reflects the real sending state.

---

## SendCampaignEmail Job - Validation and Status Update

**Problem**  
The Job fetched `CampaignSend` without eager-loading relationships and without verifying data integrity.  
The campaign's status (`sending` or `sent`) was not updated dynamically as sends were processed.

**Why it matters**  
Lack of validation can cause silent failures or unexpected errors.
Incorrect campaign status impacts reporting, dashboards, and business logic.
Monitoring of sends is incomplete without detailed error logs.

**Fix**  
Eager-loaded `contact` and `campaign` relationships to optimize queries.
Added integrity validation for the send record with detailed error logging.
Updated campaign status after each send (`refreshStatus()`), ensuring consistency between individual sends and the overall campaign status.
Detailed logging maintained for traceability.

---

## Kernel / Scheduler


**Problem**  
It was not possible to fully test the Kernel because during the tests there were no active contacts associated with the lists. 
As a result, no CampaignSend records were created, and it was not possible to verify if periodic execution and campaign status updates were working correctly.

**Why it matters**  
Although Log::info statements were added to monitor campaign execution, the logs do not appear in laravel.log. 
This may be related to the cron configuration, possibly due to the local environment not being properly configured to run the scheduler.

**Note**  
Although Log::info statements were added to monitor campaign execution, the logs do not appear in laravel.log. 
This may be related to the cron configuration, possibly due to the local environment not being properly configured to run the scheduler.


---

---

# CHANGES

## Contact Lists
- Fixed delete logic: cannot delete list if associated campaigns exist.
- Frontend displays error message: "Cannot delete list with campaigns".
- Enabled updating list names via inline input.
- Multi-select for adding multiple contacts to a list implemented.
- Pagination preserved when adding/updating/deleting contacts.

## Contacts
- Added unsubscribe endpoint: `/api/contacts/{id}/unsubscribe`.
- Multi-select assignment to contact lists enabled.

## Campaigns
- Campaign creation, update, dispatch, and view implemented.
- Status workflow:
    - `draft` → newly created
    - `sending` → emails being processed
    - `completed` → all emails sent
    - `failed` → individual send failures tracked
- Dispatch uses queued job `SendCampaignEmail`.
- Stats (`pending`, `sent`, `failed`) aggregated via database queries.
- Frontend shows buttons conditionally depending on status:
    - `Dispatch` shows only if campaign has pending emails.
    - `View` shows details.
    - `Update` and `Delete` functional.
- Fixed ENUM for `status` in campaigns table to prevent SQL truncation errors.
- Kernel schedules campaign dispatch check every minute.
- Frontend updates in real-time to reflect current status.

## General
- FormRequest classes used for validation on API endpoints.
- Proper handling of foreign key constraints.
- Pagination added to all list endpoints.
- Logs added for failed email sends with error messages.


## Testing
- Added a Feature Test: CampaignFeatureTest
- The test validates:
    - Campaign creation
    - Dispatch execution
    - Creation of campaign_sends records
  

- Note:
  - Initially, I was not familiar with writing Laravel Feature Tests.
  - I researched the topic and implemented a working test that successfully validates the campaign dispatch flow.


- Environment adjustments:
  - Using Laragon as the development server.
  - Using HeidiSQL to manage the MySQL database.
  - Avoided using SQLite for testing because Laravel Feature Tests with in-memory SQLite caused driver issues and foreign key errors.
  - Configured .env.testing to connect to the local MySQL database instead.
