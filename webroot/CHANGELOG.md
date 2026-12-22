### 5.30.0 - 2026-12-22
- Implemented: Develop changes to student attendance page filters 2 - All Classes
- Bug Fixed: Request for Access to Historical Student Subject Enrolment Data – 2025–2026 Academic Year
- Bug Fixed: Institutions > Performances > Student Report Cards: Generation takes 17–20 minutes per student, so the queue keeps growing (GY)
- Bug Fixed:  Performance>Competencies: Incorrect Modified date  when user copy Competencies from data management and 404 seen on the page at Performance>Competencie
- Bug Fixed: Institutions > Classes : Remove hardcoded Unit and Courses fields
- Bug Fixed: Core > All pages: translations are fetched one phrase per server request (about 10% of all traffic)
- Bug Fixed: Core > Institution > Students / Staff list: profile photos never load (almost every photo request returns empty)
- Bug Fixed: Core>Administration>Calendar>Add for Secondary School  Institution (Primary School)>General>Calendar : School closure calendar configured for Primary Schools should not be seen on Secondary school list or vise versa. 
- Bug Fixed: Report Cards: card is marked "Generated" when its PDF conversion fails, leaving no PDF (blank file size, excluded from Merge and Download)
- Bug Fixed: Write migration script to update report_queries table for summary to fix issues
- Bug Fixed: Directory/Institutions > Students/Staff > Add: Add a message when there is a record found in Internal Search and External Search

### 5.29.6 - 2026-12-18
- Bug Fixed: GPA : Multiple GPA record created at the same time for the same student
- Bug Fixed: GPA calculation is incorrect. 
- Bug Fixed: Institutions > Academic>  Subjects : Incorrect student counts

### 5.29.5 - 2026-12-17
- Bug Fixed: Student Transition (grade change) updates the enrolment grade but leaves the class and subject records on the old grade, and marks the previous year "Transferred" instead of "Repeated"
- Bug Fixed: Institutions > Performance > Report Cards > Comments : The comments do not show until their respective report cards are not generated. 
- Bug Fixed: Report Cards > Merge and Download PDF returns another school's report cards or misses some cards when merges run at the same time; merge also adds heavy load to the app server
- Bug Fixed: Core>Institution>Academic>Classes: The student not getting added to the homeroom
- Bug Fixed: Institution > Students : Students with a locked account are missing from Institution > Students

### 5.29.4 - 2026-12-12
- Bug Fixed: Report cards: fixed template images (e.g. Ministry crest) are invisible in generated PDFs. The transparency step treats a missing opacity value as 0%.

### 5.29.3 - 2026-12-11
- Bug Fixed: CGPA calculation : CGPA should only include the latest GPA when student has attended multiple grades

### 5.29.2 - 2026-12-09
- Bug Fixed: Institutions > Performances > Student Report Cards : Long queue and delays when generating Report Cards
- Bug Fixed: Core > Institution > Attendance > Students: No Scheduled Class button runs out of server memory and undoes itself when the user retries

### 5.29.1 - 2026-12-04
- Bug Fixed: Core>Institution>Report Cards>Comments : Homeroom Teacher tab missing from Report Card>Comments page for Prinicipal despite having permissions

### 5.29.0 - 2026-12-03
- Implemented: Develop changes to Institutions > Report Cards > Comments > Homeroom teacher tab to show Mark for individual subjects for each assessment period
- Implemented: Develop changes to infrastructure reports
- Implemented: Institutions > Performances > Report Cards : Move Comments tab to Report Cards navigation
- Bug Fixed: Institution > Students > Add: When we enter a student's DOB (e.g., 09/10/2020) and save the record, the system automatically changes the date to 10/09/2020 once saved.
- Bug Fixed: Institution > Dashboard > Attendance : A grade that does not exist for the Institution is seen in the Institution Dashboard & The attendance count is not matching what is displayed in the Institution Dashboard.
- Bug Fixed: Administration > Security > Roles > Permissions : Introduce an Execute function for the Institutions > Students > Academic > Absences tab
- Bug Fixed: Administration > System Setup > Academic Periods: Setting a second-level period (e.g. Term) as Current makes Academic Period dropdowns across modules default to the term, hiding year-level data
- Bug Fixed: Webhook queue repeatedly sends completed jobs and jobs that have exhausted retries
- Bug Fixed: Concurrent webhook processors can send the same queued job multiple times
- Bug Fixed: Directory > Merge : Duplicate Student Accounts Still Appearing in Attendance and Gradebooks
- Bug Fixed: Institutions > Attendances > Students : Attendances are still editable even though Academic Period is set to not editable

### 5.28.1 - 2026-11-26
- Bug Fixed: the same user goes to the workbench the latest request shows up. 
- Bug Fixed: Core>Administration>>Assessments:User is not able to see the drop down values

### 5.28.0 - 2026-11-24
- Implemented: Develop changes to student attendance page filters
- Implemented: Develop Class Average Placeholder by Subject on Student Report Cards
- Implemented: Administrations > Performances > Report Cards : Develop Extracurricular Placeholders
- Implemented: Institutions > Students : Implement link to Pending request
- Bug Fixed: Institutions > Assessments > Report : T2-MID marks are not showing up even when weight is no longer 0
- Bug Fixed: Administration > Communications > Alerts > Retirement Warning : Retirement alerts are not triggered for users crossing threshold and value and pendind alerts in logs
- Bug Fixed: Core>Institution>Student>Add>Transfer : Unable to transfer student via add student
- Bug Fixed: Institutions > Students > Bulk Transfer : Student when transferred via Bulk Transfer (Student Status : Graduated) is seen to be associated with two security groups, the previous institution and the new institution 

### 5.27.0 - 2026-11-20
- Implemented: Develop Reports > Staff > Staff Employments Report
- Bug Fixed: Core>Institutions>Students>Promote : On clicking Save to promote a student a 404 error is seen
- Bug Fixed: Core>Reports>Institutions>Generate Student Attendance Summary Report : Regional filters do not work for Student Attendance Summary Report
- Bug Fixed: Report > Surveys >  Survey Report : User sees "The provided value is invalid" for institution field when submitting report form
- Bug Fixed: Data Management > Copy Competencies : Competency Criterias did not get copied over
- Bug Fixed: Institutions > Performances > Assessment > Reports : Unknown field "Applied Weight" is showing in this page
- Bug Fixed: Administration > Performance > Assessments > Assessment Periods : User when editing assesment periods the assessment grading type returns to default value when clicking on edit rather than the previously saved values.

### 5.26.0 - 2026-11-19
- Implemented: Develop a function and permission to view PDF files
- Bug Fixed: Core>Personal > Students > Academic > Classes : Excessive Records Displayed Under Student Classes
- Bug Fixed: Institutions > Performances > Report Cards : If there are no teacher assigned to the subject, use the latest past teacher.
- Bug Fixed: Administration > Security > Roles > Permissions : Introduce an Execute function for the Institutions > Attendance page > Export button
- Bug Fixed: Institutions > Students : Inconsistent counts across corresponding pages
- Bug Fixed: Institutions > Report Card > Templates : System only display 1 secondary teacher
- Bug Fixed: Staff > General > Account : Remove Duties showing up as Roles in the accounts tab
- Bug Fixed: Administrations > System Configurations > Add New Students : Configuration is applied across whole system and not individual programmes
- Bug Fixed: Core>Institutions>Students>Promote : On clicking Cancel at  promote  a student page  404 error is seen
- Bug Fixed: Administration > Updates : User sees 404 not found on updates page.

### 5.25.0 - 2026-11-13
- Implemented: Hide the My Classes and My Subjects permissions and add new Classes and Subjects permissions
- Bug Fixed: Core>Institution>Attendance>Student >Export report: Actual names of periods are not displayed correctly  in the downloaded report. 
- Bug Fixed: Core>Administration>System configuration : Limit be implemented on principals ability to create new students to only preschool level 1 & 2 and infant 1 only

### 5.24.0 - 2026-11-11
- Implemented: Develop absence placeholders for student report cards 
- Implemented: Develop changes to Administration > Performance > Assessments > Assessments Periods > Edit: The field period weight is not editable
- Implemented: Develop Institution > Statistics > Standard Reports
- Implemented: Develop changes to colors in student attendance
- Bug Fixed: Institution > Students > Student > General > Transport : On clicking View, a message shows that says Record does not exist. 
- Bug Fixed: Core>Institution>Students : User cannot see the view profile button
- Bug Fixed: Instiutition > Performance > Report Card : Subject Teacher Placeholder Includes Additional Characters and Gender Information
- Bug Fixed: Core>Administration>Workflow> Steps & Core>Personal>Cases>Add : No workflow present to add Assignee
- Bug Fixed: Reports > Institutions > Student Attendance Report : Issue in Student Attendance Report
- Bug Fixed: Administration>System Setup>Education Structure : Search not taking more than one word
- Bug Fixed: Core>Institution>Staff : The staff transfer list does not appear under "Pending Transfer Out" option

### 5.23.0 - 2026-11-02
- Bug Fixed: Missing date from Student > Attendance: Export 
- Bug Fixed: Core>Institutions>Student>Counselling>Add : Page freezes as reported
- Bug Fixed: Reports > Institutions > Student Attendance Report : Rename from Student Attendance Report to Individual Students Attendance Report
- Bug Fixed: Institutions >> School Name>>Students>> Student Transfer Out: when user add all mandatory fields 404 error is displayed
- Bug Fixed: Administration>Communication>Notices : The bullets or numbering that is applied when editing a notice does not reflect once the notice is published & Notices are not visible to other users except for the Super Admin user.
- Bug Fixed: Reports > Institutions > Attendance Summary Report : User sees 404 not found error when trying to generate report
- Bug Fixed: Institutions>>School Name>>Schedule Timetables: Erro displayed when user click on back arrow
- Bug Fixed: Limit principals ability to create new students to only preschool level 1 & 2 and infant 1 only
- Bug Fixed: Administration > Field Options >>Duties section, : When adding a security role, there is no option to undo it, as there is no blank option available.
- Bug Fixed: Institutions >>Name>> Institution Grades:  Only error message is displayed while user try to add records without mandatory fields.
- Bug Fixed: Personal   System Admin - Overview   Comments: 404 error is displayed when user select all mandatory fields and click on save 
- Bug Fixed: Institutions>>Name >>  Student Attendances : Layout is not correct when user change attendance
- Bug Fixed: Incorrect reason for absent > Attendance: Export
- Bug Fixed: Institutions >> School Name>>Students>> Import: 404 error is displayed when user try to change the Feature
- Bug Fixed: Administration > Field Options >>Duties section : 404 error is displayed when user didn't select Staff and click on save.

### 5.22.0 - 2026-10-22
- Implemented: Issue with Schedules – Curriculum Subjects and Timetable Configuration
- Implemented: Develop a function to upload custom reports 
- Implemented: Develop education structure reports
- Implemented: Develop a scanned report
- Implemented: Develop a migration script for report_queries_log
- Bug Fixed: Core>Institution>Transport>Trips: Passenger option missing
- Bug Fixed: Core>Institution>Students>Undo: On Undo-ing the page reverts back to the main edit page without making any changes & Promoted Class does not appear in the Undo list 
- Bug Fixed: Institutions > Attendances > Students: Education Grade should act as a filter
- Bug Fixed: Core>Administration>Data Management : Copied report card templates not appearing under Report Cards - Templates page
- Bug Fixed: Reports > List Page : Users should be able to see the only reports that are generated by them
- Bug Fixed: Core > Institution > Students : Pending withdraw can't complete due to other pending requests
- Bug Fixed: Reports > Institutions > Student Attendance Weekly Report : Rename from Student Attendance Weekly Report to  Student Attendance Report 
- Bug Fixed: Core > Institution > Scanned : Export Button is not clear and no titles for the date fields
- Bug Fixed: Administration > Communications > Alerts : Repeated triggering of the same attendance alert rule after its configured threshold has been reached

### 5.21.4 - 2026-10-16
- Bug Fixed: Security > Roles > Permissions : No Permission available for Scanned Component
- Bug Fixed: Core>Reports>Audits>Add Deleted Records Report : Error seen when generating Deleted Records Report
- Bug Fixed: Reports > Performances : Error when Generating a Performance Report
- Bug Fixed: Core>Reports>Staff>Staff Leave: Error seen when generating report. 
- Bug Fixed: Institutions > Staff > Add :  when a new staff member is being added, when the account is saved the email is retained as the username, however, all the details belonged to someone else and the created and last modified details were another user
- Bug Fixed: Enable OpenEMIS Admissions User External Search Through Core REST APIs
- Bug Fixed: Core>Institution>Students : Total Number of student does not match Dashboard

### 5.21.3 - 2026-10-13
- Bug Fixed: Reports : Allow selection of All institutions in filter
- Bug Fixed: Core>Institution>Students>All Status from dropdown: When selecting All statuses from the dropdown, the selection slides back automatically to Enrolled.
- Bug Fixed: Workbench : Invalid items showing up in workbench
- Bug Fixed: Core>Institution>Staff > Add : Available teacher position is not showing up on the Add Staff Dropdown

### 5.21.2 - 2026-10-08
- Bug Fixed: Insitutions > Scanned (API) :  https://demo.axaemis.ai/core/api/v4/scanned shows 500 Server 

### 5.21.1 - 2026-10-05
- Bug Fixed: Institutions > Students > Transfer Pending Out : System sets "1 January 2026" as the default Start date in New institution
- Bug Fixed: Core>Reports>Student>Counselling Report: User sees Error status when trying to generate report.
- Bug Fixed: Core>Directory>Staff - Kevin Sealy (1833657107)>Careers>Positions page : Error seen at the approval stage. : 

### 5.21.0 - 2026-10-01
- Implemented: Develop changes to Institution > Statistics > Standard > Student Attendance Weekly Report
- Implemented: Develop student attendance report
- Implemented: Develop scale question type in Staff Appraisals feature
- Implemented: Set institution, student and staff standard non mandatory fields to visible/invisible and set the field sequence
- Bug Fixed: Core>Administration>Security>Users: No permission to allow User other than super admin to sync students
- Bug Fixed: Admissions API(v4)  - api/v4/users/generate-openemis-id : Is not working                                      | Core > Institution > Students Search : Students generated without openemis ID when searched give 404 not found 
- Bug Fixed: Core>Institutions>Students>Promotions: Save as draft feature is not working.
- Bug Fixed: Institutions > Classes  : Student counts are inaccurate
- Bug Fixed: Reports > Performances : Generating a Performance Report on the EMIS side is currently not working
- Bug Fixed: Directory>>Student name>>Directories>>Languages: 404 Error is displayed when user click on Cancel button at>>Directory>>Student name>>Languages
- Bug Fixed: Workbench : Pending issues are not showing up in workbench eventhough it is assigned to user
- Bug Fixed: Core>Directory > Import : In OpenEMIS_Core_Import_Users_Passed file OpenEMIS ID was missing
- Bug Fixed: Competencies>>Competency Templates: 404 error is displayed
- Bug Fixed: Core>Institutions>Academic>Subjects	: When a change is made to a subject of a particular level and the user returns to the main Subjects page, it reverts to the main first page.
- Bug Fixed: Header > Notices : System shows red notice on envelope icon when there are no notices

### 5.20.0 - 2026-09-23
- Implemented: Upgrade repo ikrst-cakephp-webhooks to CakePHP v5
- Implemented: Develop staff profile placeholders
- Bug Fixed: Core>Institution>Students>Delete : Error 404 seen on clicking deleting student
- Bug Fixed: Institution > Students > General > Guardian > View : User is redirected to Directory when trying to view Guardian profile and thus as a principal/teacher they are unable to see.
- Bug Fixed: Directory >>Import Users :When a file with inadequate information was uploaded the system displayed 404 error .
- Bug Fixed: Identities : 404 Error is displayed when user click on Cancel button at>>Directory>>Student name>>Identities
- Bug Fixed: Institution> General > Profiles > Classes & Students : User sees failed as error message when trying to generate Classes profile.
- Bug Fixed: api v5 documentation does not render
- Bug Fixed: Attendances > Students : Reorder Education Grade and move it above Class. 
- Bug Fixed: Institutions > Students > Undo : An exclamation mark with a message is displayed for Student who has already been enrolled at another institution
- Bug Fixed: Institution>Cases: Cases are not triggered even when conditions are met

### 5.19.0 - 2026-09-14
- Bug Fixed: Institutions > Scanned : UI buttons do now follow the system theme
- Bug Fixed: SSO Plugin : Fix OAuth Compatibility Issues in CakePHP 5 and Assess Deprecated Authentication APIs
- Bug Fixed: Institutions > Staff : Implement All Status in the status dropdown
- Bug Fixed: Core>Directory>Search user records>Merge: Merged account still seen on the Directory after merge is completed.
- Bug Fixed: Student Status Updates remain stuck as "Not Executed" even after the effective date passes. The background withdrawal processing shell fails silently and has no retry mechanism.
- Bug Fixed: Setup : Wizard is no longer triggered during local installation
- Bug Fixed: Administration: Check all view pages to ensure that the following fields are standard
- Implemented: Develop an Institution > Statistics > Standard > Student Attendance Weekly Report
### 5.18.0 - 2026-09-03
- Bug Fixed: CLONE - Upgrade OpenEMIS Core to CakePHP 5-(Institutions) : When logged in as a teacher part two
- Implemented: Develop Duties feature enhancements
- Bug Fixed: Institutions > Scanned : UI buttons are not following the System Theme, Scanned documents do not show up and Export button does not export an Excel file.
- Bug Fixed: Institution > Students  > Contacts : 404 error when adding same contacts
- Bug Fixed: Institution > Meals > Students > View : KD Minidashboard and Classdropdown error.
- Bug Fixed: Institutions > Students > Risk > View: Data should be showing for all columns
- Bug Fixed: Update summary_student_attendances and summary_area_institution_grade_attendances tables to only generate current academic_period
- Bug Fixed: Reports>Staff : Got error on generating the Staff out of school report.
- Implemented: Control over the exam result release
- Implemented: Develop an import function for the houses feature

### 5.17.3 - 2026-08-28
- Bug Fixed: Core>Directory>import: When a file with inadequate information was uploaded the system did not show the error fields with and error report

### 5.17.2 - 2026-08-26
- Bug Fixed: Administrations > Performances > Assessment > Assessment Periods : 404 Error usort(): Argument #1 ($array) must be of type array, null given

### 5.17.1 - 2026-08-21
- Bug Fixed: MySQL 8.4 Upgrade Regression Testing on BS MOE TST
- Bug Fixed: Administrations > System Configurations : SAML SSO is no longer working upon login

### 5.17.0 - 2026-08-19
- Bug Fixed: Institution Bugs: Gives 404 on addition and deletion, however performs that action.
- Bug Fixed: Registrations: When registering student with custom field file and file is uploaded, file is not seen in student list page.
- Bug Fixed: Remove unneccessary files on filesystem
- Bug Fixed: Docker container not working.
- Bug Fixed: Core>Directory>Search user records>Merge : Investigate why merge failed
- Implemented: Develop password rotation policy
- Implemented: Develop fuction to archive Student Report Cards
- Implemented: Develop a Teacher Classes report
- Implemented: Develop system configuration - Administrations > System Setup > System Configurations > Student Settings : Allow users to enrol students to multiple programmes
- Implemented: Develop an account locked function
- Bug Fixed: Report: Form pages load a new form on revisit, causing field reshuffling and hidden filters
- Implemented: Develop changes to user contacts
- Bug Fixed: Administrations > Profiles > Institutions : Time taken to generate Institution Profile is too long
- Bug Fixed: Administrations > System Setup > Labels : System does not update Address Area in affected pages
- Bug Fixed: Institution > Students > Timetables : User sees a blank screen
- Implemented: Check and remove (where appropriate) the set foreign_key_checks = 0 
- Implemented: Develop changes to increase attachment size from 2MB to 10MB

### 5.16.0 - 2026-08-11
- Bug Fixed: Registrations > Add: No email is received when a student is in Open, Pending Approval, Approved or Pending cancellation state.
- Bug Fixed: Core>Reports>Institution>Student Absence Report/Student Absence Per day Report:
- Bug Fixed: Core>Administration>Security >Groups:  In security Group when user tries to search for a user, the system reports an error 404. Any subsequent attempt to return to this group returns a 404 error.
- Implemented: Add Import function to Translations
- Implemented: Develop Siblings feature
- Implemented: Develop system configuration for add student by grade
- Implemented: Develop changes to health feature
- Implemented: Develop a migration script to add / update database table descriptions 
- Bug Fixed: Change field options name 
- Bug Fixed: Institution > Messaging : Messaging Alerts and SMS need to be triggered automatically.
- Bug Fixed: Reports: Change the dropdown for selecting institution to multi select dropdown
- Implemented: Develop migration script to remove summary_institution_student_absences
- Implemented: Develop Counselling Report
- Implemented: Develop changes to updates email address from support@openemis.org to updates@openemis.org
- Bug Fixed: Institutions>Students>Select Student>Counselling
- Bug Fixed: Core>Administration>Communications>Alert Rules : Security Roles should retrieve all the available roles in the system
- Bug Fixed: Reports > Institutions > Student Report : Reports get stuck when generating
- Implemented: Develop enhancement of OpenEMIS Core Staff Salary Module
- Bug Fixed: Table displaying all records even when selected :  display 10 records.
- Bug Fixed: Core>Administration: Review mandatory fields

### 5.15.2 - 2026-07-31
- Bug Fixed: Date is saving the wrong value throughout multiple pages
- Bug Fixed: Institutions>Students>List: Enrolled(Repeater) will reflect if the previous academic is Repeated/ Withdrawn/ Promoted/ Graduated but yet assign to the same Education Grade.
- Bug Fixed: Institutions>Staff>Career>Leave Tab: Last executed user does not match the user who executes the workflow
- Bug Fixed: Institutions>Performance>Report Cards: Report card generation is not found for student that is enrolled during Christmas term
- Bug Fixed: Institution > student > special needs: Dropdown fields to be marked mandatory
- Bug Fixed: Core>Directory>Select User type as Guardian>Search>view>Guardian>student:  Left sidebar panel disappears unexpectedly.
- Bug Fixed: Develop Registrations and Accreditations features-Add buttons are missing
- Bug Fixed: Administration>System Configuration>Authentication: Dropdown is not working properly when authentication is selected
- Bug Fixed: 404 Error when workflow state changes from Pending Approval -> Approved
- Bug Fixed: Reports > Institutions > Classes : Issues in Classes Report
- Bug Fixed: API: Responses are not showing correctly

### 5.15.1 - 2026-07-21
- Bug Fixed: Core>Administration>Data Management>Copy : Copying of Institution Programmes, Grades and Subjects is not successful in gy-moe environment
- Bug Fixed: Migration script to fix the query_sql
- Bug Fixed: Admissions > Login : Currently when navigating to Admissions users see Administrator credentials in the API payload
- Bug Fixed: Institution> Attendance> Staff : The staff attendance system is not allowing attendance records to be saved unless AM or PM is manually entered.
- Bug Fixed: Directory > Users > Edit Page : Date field does not allow user to select other dates outside of today's date
- Bug Fixed: Institutions > Staff > Add Page : Error message says "Please enter valid Identity number"
- Bug Fixed: Report generation issue in age outliers and validation report.
- Bug Fixed: Administration>System Configuration>Themes: OpenEMIS Registration should show OpenEMIS Admissions
- Bug Fixed: Reports> Institutions : Unable to download report due to Error. The Principal is not able to download despite having the right permissions in Administration.

### [5.15.0] - 2026-07-06
- Bug Fixed: Core>Administration>System Setup>Attendances>Status: Should be able to modify the Mark Type without encountering any errors.
- Implemented: Develop configuration for next programme
- Implemented: Develop formatting changes to the notices
- Bug Fixed: Personal > Health: 2 fields are missing even when permission from security roles is given for them, when logged as student.
- Bug Fixed: Institution>Students>Student Profile>Academic>Edit: Clicking on edit button makes no change
- Bug Fixed: Directory > Advanced Search: Advanced Search does not trim leading/trailing spaces for Name and ID fields
- Bug Fixed: Institutions > Academic > Subjects > Add : When adding in previous academic year, system will add Institution Subjects and link it to the wrong education_grade_id
- Bug Fixed: Core>Reports>Data Quality>Validity Report: Everything is showing 0 despite there being data to show on the interface.
- Bug Fixed: Core>Institutions>Students>General>Guardians tab:All other tabs disappear when one clicks on the Guardians tab
- Bug Fixed: Administrations > System Setup > Education Structure : Remove the Copy feature at the top
- Bug Fixed: Directory > Advanced Search > Contact Number : Advanced Search with contact number not working

### [5.14.0] - 2026-06-23
- Implemented: Develop behaviour placeholders for institution profiles report - part 2
- Implemented: Develop External Data Source - Sync function
- Implemented: Develop Staff Attendance feature v4 APIs - Part 2
- Bug Fixed: Core>Institution>Performance>Assessment:Deleted Marks do not stay deleted
- Bug Fixed: Institutions>Staff>Health>Allergies, Consultation, Insurances: 404 when adding
- Bug Fixed: Core>Institutions>Attendance>Student >Edit : When switching between All days and Single Day ,The attendance mark type behaviour does not reflect the same.
- Bug Fixed: Institution>Students>Select Student>Guardians tab: When clicking on Select > View, the system doesn't show all the guardian information; it shows only the name and the relation
- Bug Fixed: Directory/Personal > Students > Academic > Assessments: Assessments are not showing up
- Bug Fixed: DB: Index statuses for report_card_processes and institution_students_report_cards

### [5.13.0] - 2026-06-10
- Implemented: Develop change to Reports > Institutions and Reports > Students and and Reports > Staff to include the option to select multiple institutions 
- Bug Fixed: Institution>Attendance>Staff>Edit: Unable to save record
- Bug Fixed: Institutitions> Students > Withdraw/Enroll : Error seen "Please add value".
- Bug Fixed: Administration > Communication > Alert Rules > Create Alert rule for student enrollment > View/Edit : Gives 404
- Bug Fixed: Institutions>Attendance>Students>Edit>Mark attendance>Return: On a day when No Scheduled Classes were already chosen, the users are unable to mark attendance later.
- Bug Fixed: Institutions>Performance>GPA: Unable to delete cumulative gpa
- Bug Fixed: Reports > Institutions > Institutions > View : Unable to view a report generated for single institution.
- Bug Fixed: Institution>Staff>Edit: The shift change request automatically goes to the Approved Status without any manual approval.
- Bug Fixed: Administrations > System Configurations > Columns for Student List: should be able to choose the Identity Type from System Configurations page.
- Bug Fixed: C1. SQL injection via ORDER BY in the v5 CRUD API

### [5.12.0] - 2026-06-03
- Implemented: Develop Async Runtime Consolidation - Part 2
- Implemented: Develop notification banner for all profile features
- Implemented: Develop changes to the Reports > Institution > Programmes Report to include institution type
- Bug Fixed: Security fix for v5 API-Core Part Two
- Bug Fixed: Institutions>Students>Add: OpenEMIS ID is not being generated correctly
- Bug Fixed: Institution>Students>Add: No other country but Turks & Caicos is visible.
- Bug Fixed: Registrations:When creating an user from registration, last executed user is not showing correctly
- Bug Fixed: Administration>system>survey>forms>status>add: the forms not having filters is giving error on submitting.

### [5.11.1] - 2026-05-22
- Bug Fixed: Institution>Attendance>Staff>Edit: The changed time values did not take.
- Bug Fixed: Institutions>Add: Giving message "For Developer: You should put institution_id into query string first"

### [5.11.0] - 2026-05-20
- Implemented: Develop Async Runtime Consolidation
- Bug Fixed: Institutions > Report Cards > Comments : Issues when viewing Multi Grade Classes
- Bug Fixed: Personal: Check all view pages to ensure that the following fields are standard
- Bug Fixed: Institutions > Students > Finance > Bank Accounts > Edit : Gives 404.
- Bug Fixed: Personal > Professional : Gives 404 for adding fields, when logged in as teacher.
- Bug Fixed: Institutions > Academic >Houses > Add: When trying to add a house just after deleting any previous house it gives 404.

### [5.10.0] - 2026-05-15
- Implemented: Develop Registrations and Accreditations features
- Implemented: Develop a new configuration to determine if GPA and Cumulative GPA should be will recalculated when report cards are generated
- Implemented: Develop behaviour placeholders for institution profiles report
- Bug Fixed: Security fix for v5 API-Core
- Bug Fixed: CakePHP 5 - Administration > Archive
- Bug Fixed: Update summary_student_attendances and summary_area_institution_grade_attendances tables
- Bug Fixed: Institutions>Dashboard: Rename the labels on the visualizations seen below to Number of Students and Number of Staff.
- Bug Fixed: Administrations > Surveys : Filters and Recipients tab are not showing even though permission is given
- Bug Fixed: Directory>Add: Able to save National Identity Number value without any validation check being implemented.
- Bug Fixed: Administrations > Surveys : No delete permission
- Bug Fixed: Administration > Examinations > Results > Import Template: User should be upload template and upload result

### [5.9.0] - 2026-05-08
- Implemented: Develop changes to the Reports > Institution > Staff Report to include staff custom fields
- Bug Fixed: Investigate the cause of queries the system configuration timezone
- Bug Fixed: Institutions>Performance>GPA: The GPA & CGPA in the generated report card is empty for the student Jimmy Olbrice (1600991587) at C. I. Gibson
- Bug Fixed: Institutions > Students > GPA tab: The system calculates the Cumulative GPA based on all available GPA values for the configured education grades.
- Bug Fixed: Institution > Attendances : Student being enrolled but not shown on attendance
- Bug Fixed: Report Card>Comments: Subject Teacher is not seeing subjects correctly when they have homeroom teacher role
- Bug Fixed: Administration>system setup>Custom field:Issue in custom field
- Bug Fixed: Directory>Merge: Merge is not completed properly
- Bug Fixed: Administration>System Setup>Field Options>Contact Types: The system accepts invalid email ID's to be saved in the Staff/Student Overview page
- Bug Fixed: Administration > Survey > Forms > Add: Section gets removed after page refresh when adding question to newly created form section
- Bug Fixed: Institution>Student (2904672460)>Identities tab>Edit: Message is not found
- Bug Fixed: Institutions>Survey>Forms: Institutions>Survey>Forms: The selection made on the dropdowns does not do the sorting as expected.

### [5.8.0] - 2026-05-04
- Implemented: Develop an asynchronous alerts queue in laravel
- Implemented: Develop a page that allows user to confirm if merge is successful
- Implemented: Export Institution, Student and Staff history as PDF
- Bug Fixed: Administration>Performance>Report Cards>Add: Unable to add report card
- Bug Fixed: Administration>Security>Users: Remove password column
- Bug Fixed: Remove .claude folders
- Bug Fixed: Institutions>Attendance>Students>Export: The Student Attendance Export when generated on a day for which no attendance was marked the file shows all students to be present.
- Bug Fixed: Institutions>Students>Academic>Competencies>Import: User is not able to import

### [5.7.0] - 2026-04-09
- Implemented: Develop webhooks in Laravel
- Bug Fixed: Institutions>Academic>Classes>Add: User gets a error 404 when adding a class on clicking Save.
- Bug Fixed: Core >Institution>Report Cards>Comments
- Bug Fixed: COPY - Issues from POCOR-9607 & POCOR-9604
- Bug Fixed: Institutions>Students>Add: Able to add Student successfully but the student is not seen in the Student list for the year in which she was added
- Bug Fixed: Institution>Behaviors>Students: Survey Status Filter does not maintain the selection made, it reverts back to All Categories on loading.
- Bug Fixed: Institutions > Students > Academic > Assessments: System should not add up all marks from all schools.
- Bug Fixed: Reports>Staff>Add>Generate Staff Subjects Report>View: Should be able to view file without any errors regardless of the size of the file
- Bug Fixed: Institution>Behaviors>Students>Export: Export button is missing
- Bug Fixed: Administration>System Setup>System Configuration: Pagination is showing double arrow
- Bug Fixed: Core>Institutions>Attendance>Staff>Edit: User can set the Time Out before the Time In

### [5.6.0] - 2026-04-02
- Implemented: Develop "Absent" count on Staff attendance mini dashboard
- Bug Fixed: Institution>Behaviors>Students>Export: Error 404 seen on clicking on Export
- Bug Fixed: CakePHP 5 - Administration - Failed Cases
- Bug Fixed: CakePHP 5 - Administration - Related Cases
- Bug Fixed: Institutions > Behaviour > Students > Delete: Delete is not showing any associated records
- Bug Fixed: Administration>Security>Roles>System Roles tab>Edit: On clicking Save, the page refreshes and comes back to the same edit page with no changes being saved.
- Bug Fixed: Institution>Attendance>Students>Export: Day-wise attendance columns are empty
- Bug Fixed: Institutions>Staff>Career>Subjects: The search bar is not working as expected
- Bug Fixed: Directory>Student>Merge: Error 404 seen on attempting to merge student
- Bug Fixed: Attendance>Students>No scheduled lessons: No schedule lesson is not working when no attendances are marked.
- Bug Fixed: Institution>Academic>Subjects>Edit: System doesn't enable Save button when the Subject name field is edited, it is only enabled after some other fields are modified.

### [5.5.0] - 2026-03-30
- Implemented: Develop a migration script to prevent duplicates in the summary_area_institution_grade_attendances database table
- Implemented: Develop Infrastructure Utilities report
- Implemented: Develop changes to the OpenEMIS Core API page to include the version number
- Bug Fixed: Attendance>Students>Edit>Mark attendance>Click No Scheduled Classes: No schedule class is not working properly
- Bug Fixed: Save Student API(Add/Update): API is not saving the Profile Photo correctly.
- Bug Fixed: Instituitons>Students>Attendance: Last date of each week is overlapping the first day of the following week
- Bug Fixed: Administration>System Setup>System Configurations>Products List (Dropdown): Error 404 seen on clicking Save on the Products List dropdown.
- Bug Fixed: Institutions > Students > Timetable > View: Timetable is empty even though there is data for the class
- Bug Fixed: Core>Institutions>Performance>Assessments>Edit: When entering grades in the Gradebook, selecting a grade cell and then clicking outside of the cell without entering a value triggers an error message.
- Bug Fixed: Institutions > Performances > Report Cards : Investigate why placeholder for Male/Female students counts does not match Institution > Classes

### [5.4.1] - 2026-03-19
- Bug Fixed: Reports > Customs: Area Filters is not showing the proper data for country area
- Bug Fixed: Institution>Academic>Feeders>Incoming: View is getting 404 error
- Bug Fixed: CakePHP v5 Report Bugs.
- Bug Fixed: Administration>System Setup>Field Options>Staff Positions Titles: Security roles is not updated even though field option security role is changed
- Bug Fixed: Reports > Scholarship > Scholarship Applications Report: Add qualification level and qualification name columns
- Bug Fixed: Administration>Performance>Assessment>Assessment Periods tab:The system rounds up the Period Weight 0.025 to 0.03.
- Bug Fixed: Administration>Security>Roles: Download Institution Profile is divided into download institution pdf and download institution excel

### [5.4.0] - 2026-03-13
- Implemented: Develop changes to Infrastructure > Utilities > Internet, electricity and telephone pages
- Implemented: Develop a search function for the assessment feature
- Bug Fixed: Administration>Performance>Report Cards: When calculating Cumulative GPA, use the latest GPA for that term
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5-(Institutions) : When logged in as a teacher.
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5-(Administration)
- Bug Fixed: Institutions > Survey > Form > Export : 404 error
- Bug Fixed: Institutions>Academic>Classes>Edit: Label for Secondary Teacher is not working properly
- Bug Fixed: Institutions>Students>List>Select Student>Overview page: The Nationality and the Identity are not visible in the overview page
- Bug Fixed: Institution>Schedule>Interval>Edit: User getting 404 error when saving
- Bug Fixed: Institutions>General>Institutions: Profile is stuck in progress
- Bug Fixed: Report>Performance>Assessment: Change Assessment Period dropdown to a multi select filter page
- Bug Fixed: Reports : Reports order are inconsistent
- Bug Fixed: Administration > System Setup > Custom Fields > Institutions > Pages: Checkbox custom field is mandatory but user is still able to save without filling it up

### [5.3.0] - 2026-03-05
- Implemented: Develop changes to institutions dropdown on the staff qualifications page
- Bug Fixed: Institutions > Staff > General > Nationalities > Add: Getting 404 error when saved
- Bug Fixed: Attendance API is getting null period id and name
- Bug Fixed: Institutions>Appointments>Positions>Import: System shows 404 error
- Bug Fixed: Administration>Performance>Report Cards: There is no data nor the background logo showing when generating:
- Bug Fixed: Institutions>Performance>Report Cards: Replace Email column with PDF File Size

### [5.2.0] - 2026-02-27
- Implemented: Develop a standard report with filters for Reports > Performance > Competencies
- Bug Fixed: Administration>System Configuration>Student Settings>Maximum Students Per Class/Subject: Allows user to set to 1000
- Bug Fixed: Institution>Attendance>Student>Classes: When switching classes, the loader starts and the page doesn't finish loading
- Bug Fixed: Institutions>Students>Add: The default country name does not figure on top of the Nationality dropdown
- Bug Fixed: Reports>Institutions>Students: Report is showing wrong status
- Bug Fixed: Institutions>General>Contacts>People: The Phone number and Email address fields should not be mandatory in the Institution Contact Persons page/form
- Bug Fixed: Institution > Staff > Finance > Salaries: Create labels for Gross Salary and Net Salary
- Bug Fixed: Institutions>Performance>Report Cards: Merge and download pdf is getting same user when error is occured for one of the users
- Bug Fixed: Institutions > Students > Timetable > View: Getting 404 error when viewed
- Bug Fixed: Institutions>Students>General>Overview>Edit: 404 error when viewed

### [5.1.0] - 2026-02-20
- Implemented: Develop a migration script to convert attendance / absence triggers to a stored procedure 
- Bug Fixed: Institutions>Performance>Report Cards: When generating report cards, it is including withdrawn students
- Bug Fixed: Institutions>Attendance>Staff: System checks the Timezone configuration before applying the validation on marking Student/Staff attendance
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5(Directory)
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5(Personal)
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5(Reports)
- Bug Fixed: Institutions>Academic>Classes: User getting 404 error when programmes are no created
- Bug Fixed: Administration>Data Management>Copy: When copying Institution Programmes for 2026, start date of the programme is showing wrongly
- Bug Fixed: Administration>Scholarships>Recipients: When adding or editing scholarship, it should redirect to the correct page

### [5.0.0] - 2026-02-06
- Implemented: Develop changes to existing webhooks in OpenEMIS Core to integrate with OpenEMIS Exams 
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5-(Urgent issues)
- Bug Fixed: Upgrade OpenEMIS Core to CakePHP 5

### [4.51.4] - 2026-04-23
- Bug Fixed: Institutions>Performance>GPA: The GPA & CGPA in the generated report card is empty for the student Jimmy Olbrice (1600991587) at C. I. Gibson

### [4.51.3] - 2026-04-09
- Bug Fixed: Institutions > Students > GPA tab: The system calculates the Cumulative GPA based on all available GPA values for the configured education grades.
- Bug Fixed: Institutions>Performance>Report Cards: Merge and download pdf is getting same user when error is occured for one of the users

### [4.51.2] - 2026-02-27
- Bug Fixed: Institutions>Attendance>Staff: System checks the Timezone configuration before applying the validation on marking Student/Staff attendance
- Bug Fixed: Administration>Performance>Report Cards: When calculating Cumulative GPA, use the latest GPA for that term

### [4.51.1] - 2026-02-02
- Bug Fixed: Institutions>Performance>Assessment: Exempt button is missing for non admin roles
- Bug Fixed: Remove own personal details from the OpenEMIS Core code
- Bug Fixed: Institutions>Performance>Assessment: GPA is showing 0.00 even though there are marks
- Bug Fixed: Institutions > Performance > Outcomes: User gets a HTTP Error 500 message.
- Bug Fixed: Attendance API is getting 500 error
- Bug Fixed: Institutions>Appointment>Positions: Unable to access Appointments>Positions page
- Bug Fixed: Preferences: Page is not loading
- Bug Fixed: Report>Staff>Staff Subjects: Subject column should be showing education subject
- Bug Fixed: Report>Institutions:Unable to generate Assets Report as the page shows and Error "This page isn't working". Error 500.

### [4.51.0] - 2026-01-13
- Implemented: Develop changes to Reports > Performance Assessment Report
- Implemented: Develop Student Marks Audit Report
- Implemented: Develop changes to the institution import feature to add an additional field (identity number)
- Bug Fixed: Institutions>Staff>Import: On importing the Staff in the system, it is automatically assigning an End Date to the staff, putting the newly assigned staff in the End of Assignment list.
- Bug Fixed: Directory>Merge: Account to be merged is not merged completely and still exist in directory
- Bug Fixed: Institutions>Attendance>Staff: Time Input Popup doesn't close for Time in/ Time out column
- Bug Fixed: Institutions>Performance>Assessments: Total marks should display when student is transferred
- Bug Fixed: Institutions> Counselling > Add/Edit Page: Change Requester Dropdown to a Search Field which search for users on the basis of OpenEMIS ID, Name or ID number.

### [4.50.0] - 2026-01-02
- Implemented: Develop sync button functions to get students examination results from OpenEMIS Exams to OpenEMIS Core
- Bug Fixed: Institutions>Add Institution: Upon Leaving Gender drop down as unselected, User is getting SQL State error[23000] | Upon Leaving Institution drop down as unselected, User is getting SQL State error[23000]
- Bug Fixed: Administration>System Setup>Labels: Modification of any label should take effect in the corresponding module immediately
- Bug Fixed: Institutions>Performance>Report Cards: Merge and download pdf is getting 404 error
- Bug Fixed: Administration> System Setup> Manuals : Updation of the Entire Manuals section required.
- Bug Fixed: Directory>Advanced Search : Searching by contact number shows 404 Error screen

### [4.49.0] - 2025-12-31
- Implemented: Develop External Data Source - Identity (Seychelles)
- Implemented: Develop changes to the cases list page column order
- Bug Fixed: Administration>System Setup>Field Options: Unable to save with specific position grade
- Bug Fixed: Institutions>Academic>Schedule>Timetables>List>Add: Start scheduling is showing blank page
- Bug Fixed: Administration>Performance>Outcomes: Academic Period is not changing
- Bug Fixed: Administration>System Setup>Localization>Translations: The translation string added in does not show up against the actual element after saving.
- Bug Fixed: Administration>System Setup>Localization>Translations: Editable should be a dropdown
- Bug Fixed: Reports>Staff>Add: Date of Birth is empty in generated staff reports
- Bug Fixed: Reports > Performance > Assessments Report: Implement an Institution Type Filter
- Bug Fixed: Administration>Examinations>Centres: User is getting 404 when adding linked institutions
- Bug Fixed: Personal>Staff>Career>Leave: Staff is unable to apply for leave(Required Staff Field which was not present in Core/v3)
- Bug Fixed: Administration>Security>Roles: User has permissions for System Configurations is unable to edit
- Bug Fixed: Institutions>Academic>Curriculars: Activity does not show up on the Student's Academic record.

### [4.48.9] - 2025-12-17
- Bug Fixed: Administration>Performance>Report Cards: GPA is showing 0.00 for another term

### [4.48.8] - 2025-12-16
- Bug Fixed: Administration>Performance>Report Cards: GPA for another term is generated

### [4.48.7] - 2025-12-11
- Bug Fixed: Institutions>Performance>GPA: Student GPA should show up against the right school.
- Bug Fixed: Institutions> Import Institution: User sees 404 error message for leaving document field empty and clicking on save
- Bug Fixed: Administration>Communication>Alert: Student attendance alert is not working
- Bug Fixed: Institutions > Performances > Assessments > Edit : Permission to Edit Assessments and All Classes/Subjects given yet user is not able to edit Assessments
- Bug Fixed: Administration > Profiles > Institutions > Profile: Report is stuck in progress
- Bug Fixed: Directory>Advanced Search : Advance Search for Staff in Directory gives 404 Error
- Bug Fixed: Report>Institutions>Students: Report should show Nevis related
- Bug Fixed: Institutions>Performance>Assessments: When marks are removed, the marks in the deleted_record table is showing null instead of the actual marks

### [4.48.6] - 2025-12-05
- Bug Fixed: Institutions>Performance>Assessments: When user is not a homeroom/secondary/subject teacher, edit assessment button should be hidden
- Bug Fixed: Institutions>Performance>Report Cards: System returns a Missing Placeholder message on the report card instead of showing a blank field.

### [4.48.5] - 2025-12-03
- Bug Fixed: Institution>Performance>Assessment: The list of subjects seen in Academic Subjects does not reflect exactly on the Performance >Assessments page
- Bug Fixed: Institutions>Students>Performance>GPA: GPA is calculating wrongly for grade 6 and grade 11
- Bug Fixed: Institutions>Performance>Report Cards: Excel and pdf are not working properly in libreoffice
- Bug Fixed: Administration>Scholarships>Applications: The User gets and error page when attempting to add a Scholarship application.
- Bug Fixed: Directory: Directory section listing is not displaying the photos
- Bug Fixed: Administration>Data Management>Copy: it is not reflecting in the Administration>Performance>Competencies when copying is done
- Bug Fixed: Directory>Import: Class name should not be mandatory

### [4.48.4] - 2025-11-28
- Bug Fixed: Institutions>Performance>Assessments>PDF: Upon clicking PDF button, user is getting 404 error
- Bug Fixed: Institutions>Attendance>Staff: Users can enter attendance for staff
- Bug Fixed: Institution>Student>List>Counselling: The list of names that appear in the Requester list is of Students.

### [4.48.3] - 2025-11-26
- Bug Fixed: Institutions>Staff>Add: User is unable to add positions to existing staff
- Bug Fixed: Directory: User is getting 404 when login
- Bug Fixed: Institutions>Infrastructure>Overview: User getting 404 error 
- Bug Fixed: Institutions>Students>Academic>Curriculars>Add: Institution curriculars showing empty

### [4.48.2] - 2025-11-21
- Bug Fixed: Institutions>Staff>Add: User is unable to add positions to existing staff
- Bug Fixed: Institutions>Add Institution: Upon Leaving Provider Field empty,user is getting 404 error

### [4.48.1] - 2025-11-14
- Bug Fixed: Administrations > System setup > System configuration: On selecting the options Staff Releases and/or Staff Transfers, the page refreshes and goes back to the default option on the dropdown.
- Bug Fixed: Institutions>Students>Transfer: Student transferred from school A to school B is showing system groups of both schools
- Bug Fixed: Institution classes api is not showing total students correctly
- Bug Fixed: Docker build for the Angular frontend not functional

### [4.48.0] - 2025-11-07
- Implemented: Develop deleted records audit report
- Implemented: Develop programme filter for performance report
- Bug Fixed: Institutions>Add>Staff: Unable to add staff
- Bug Fixed: Institutions > Survey > Form > Import : Develop an Import selection page for Survey
- Bug Fixed: Directory>Search User:Clicking on a record is taking user to the wrong Institution
- Bug Fixed: Institutions>Attendance>Staff: It should not check based on staff leave workflow name
- Bug Fixed: Reports>Institutions>Add: The report generated for one Area level shows Institutions from All Area Levels
- Bug Fixed: Administrations > Examinations > Results : Rows are missing after switching in between tabs

### [4.47.0] - 2025-10-29
- Implemented: Develop changes to rename Institution Curriculars to Curriculars
- Bug Fixed: Institution>Attendance>Staff: Assigned Staff not showing up against Attendance>Staff
- Bug Fixed: Institutions>Students>Withdraw: Creates a migration script for student withdraw and adds delete
- Bug Fixed: Adminstration>Security>Users: Users who have permissions cannot access the credentials
- Bug Fixed: Institutions>Academic>Programmes: Adds Start date to the page

### [4.46.0] - 2025-10-21
- Implemented: Develop a status field in Exempt/Unassign page
- Bug Fixed: Institution > Attendances > Students : SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction

### [4.45.0] - 2025-10-16
- Implemented: Develop institution students audit report
- Bug Fixed: Institutions>Students>Withdraw: Unable to withdraw student.
- Bug Fixed: Institutions > Classes > List Page: System does not show the Homeroom Teacher assigned to the class
- Bug Fixed: Institutions>Attendance>Staff: Staff is not showing attendance marked
- Bug Fixed: Security Users API V5: Users should be able to post images
- Bug Fixed: Directory>Students>Add: Nationalities and identity number are mandatory but not shown as mandatory

### [4.44.0] - 2025-10-10
- Implemented: Develop changes to the Staff License Report
- Implemented: Develop institution staff audit report
- Bug Fixed: Directory>Import: User is getting 404 when importing
- Bug Fixed: Instituitons>Survey>Form
- Bug Fixed: Institution>Staff>Career>Positions Tab>Edit: Error 404 seen on clicking save when mandatory fields is not entered
- Bug Fixed: Institutions>General>Overview >Edit: File is not showing in interface when uploaded
- Bug Fixed: Institutions>Attendance>Students: Edit button should not appear when period or subject is not selected
- Bug Fixed: Institutions > Performance > Report Cards: Principal placeholder is not displaying correctly
- Bug Fixed: Administration>Survey>Forms: Filter should not include Institution>Staff, Institution>Students and Institutions>Repeaters

### [4.43.3] - 2025-10-07
- Bug Fixed: Institutions>Attendance>Students: Attendance not updated correctly

### [4.43.2] - 2025-10-02
- Bug Fixed: Institutions>Attendance>Students: Attendance is not recorded correctly
- Bug Fixed: Directory>Import: User getting 404 error
- Bug Fixed: Institutions>Performance>Report Card: When publishing report card, status is not changed
- Bug Fixed: Institutions > Attendance > Students : Marking subject attendance will update other subjects as well.
- Bug Fixed: Administration>System Configurations>Webhooks: Missing fields such as institution_classes_id
- Bug Fixed: Reports > Institutions > Add > Infrastructure Option: User receives Error status when generating report.
- Bug Fixed: Administration>Communication>Alerts: Email alert not received

### [4.43.1] - 2025-09-26
- Bug Fixed: Institutions>Students>Import: Unable to import students

### [4.43.0] - 2025-09-24
- Implemented: Update the change log
- Bug Fixed: Institutions>Attendance>Students: Unable to mark attendance
- Bug Fixed: Institutions>Performance>GPA: System shows inconsistent record if no GPA Name is selected.
- Bug Fixed: Institutions>Students>Promote: Message is not found
- Bug Fixed: Institutions > Students > Pending Transfer Out > Bulk Student Transfer Out: User receives a 404 error.
- Bug Fixed: Institutions>Students List: The student list is by default filtered to all Enrolled Students. But the list below shows Withdrawn students as well
- Bug Fixed: Institutions > Performances > GPA: When student's start date is after the GPA start/end date, the student should not have GPA for that period
- Bug Fixed: Administration>Security>Users: Admin cannot edit password
- Bug Fixed: Institutions > Performance > Report Cards: Report is showing total absence & total late for the year instead of the term
- Bug Fixed: Administration>System Configurations>Webhooks: Missing fields such as institution_classes_id

### [4.42.0] - 2025-09-17
- Implemented: Develop changes to add highest qualification to the reports > institutions > staff report 
- Implemented: Develop changes to the openemis_temps table to rename the event
- Bug Fixed: Institutions > Survey > Forms > Facility Input: Answers from questions in School Information appear in questions in Facility Input
- Bug Fixed: Institutions>Students>Add: User is not able to add
- Bug Fixed: Reports>Audit>Institutions: Modified on column is empty
- Bug Fixed: Gitignore file update: environment.prod.ts
- Bug Fixed: Institutions > Contacts > People : System is still showing fax column despite having the fax removed from the institutions table

### [4.41.1] - 2025-09-11
- Bug Fixed: Institutions>Students>Import: Unable to import students
- Bug Fixed: Administration>Performance>Competencies: Unable to modify the name of the competency template. Error while saving after editing the name (refer screenshot)
- Bug Fixed: Report>Institutions: Institution needs to get refreshed to show correct filters
- Bug Fixed: Institutions>Attendance>Students: Attendance should be reflected on all days

### [4.41.0] - 2025-09-04
- Implemented: Develop changes to Administration > System Setup > Attendances
- Implemented: Develop student workflow report
- Implemented: Institutions>Survey>Forms: When approving or rejecting, it should check the survey form for unanswered mandatory questions
- Implemented: Develop changes to installation wizard to use docker database name
- Bug Fixed: Workbench > Staff Workflow: The buttons should be showing the same in the page when accessing from workbench
- Bug Fixed: Institutions>Meals>Students: Meals are not saved properly for students
- Bug Fixed: Demo OpenEMIS Core:Logs being logged but user does not show up in demo moodle
- Bug Fixed: Institutions > Performances > Assessments : System should group tabs according to Education Subjects and show all students that takes that subjects
- Bug Fixed: Institutions>Students>List: Default status should be enrolled
- Bug Fixed: Directory > Merge: Merge feature showing 404 error
- Bug Fixed: Report>Institutions>Students: Education Programme should show asterisk

### [4.40.2] - 2025-08-29
- Bug Fixed: Administrations > Data Management : Education Structure Copy gets the programme_id from the previous academic period
- Bug Fixed: Administration > System Setup > Education Structure > Cycles tab > Delete: Able to delete even when there is parent/child relations.
- Bug Fixed: Directory > Import Users : Auto generate Username and Password fields if blank
- Bug Fixed: Institutions > Finances > Consumables: System allows user to add same bin number in the same institutions

### [4.40.1] - 2025-08-26
- Bug Fixed: Administration > Performance > Report Cards: Processes showing error even though it is in progress
- Bug Fixed: Directory > Import: It is showing Password password*
- Bug Fixed: Institutions > Students > Transfer Out/Transfer In: Bulk student transfer button is missing
- Bug Fixed: Reports > Staff: Report status is displaying "error". Demo PRD is fine.
- Bug Fixed: Reports > Institutions > Add: Staff is still showing in the following attendance report even though status is "End of Assignment". Happens in Demo PRD as well.
- Bug Fixed: Institutions > Schedule > Timetable: Intervals are not showing correctly
- Bug Fixed: Administration > Performance > Report Cards: Processes showing error even though it is in progress

### [4.40.0] - 2025-08-22
- Implemented: Develop system configuration for LibreOffice for PDF generation
- Implemented: Develop changes to remove old files from master branch
- Implemented: Develop docker and docker-compose upgrade files for OpenEMIS Core
- Implemented: Develop additional filters for the Administration > Performance > Report Cards > Overview page
- Bug Fixed: Administration > System Setup > Custom Fields > Infrastructure: User is unable to view and edit
- Bug Fixed: Institutions > Students > Transfer: User receives a 404 error
- Bug Fixed: Reports > Institutions > Institution Infrastructure Summary Report: User is getting 404 error
- Bug Fixed: Directory > Import: Username and password are not mandatory in the template however when importing, it is mandatory
- Bug Fixed: Administration > System Setup > Administrative Boundaries > Areas (Education) -> 0 should be displayed as 0
- Bug Fixed: Institutions > Academic > Programmes : Programmes are not copied over
- Bug Fixed: Reports > Performance > Add: Data is not showing correctly
- Bug Fixed: Directory: User that is inactive should not be showing in the directory
- Bug Fixed: Directory > Import: Template displays Education Grade Code for all academic years.
- Bug Fixed: Institution API is not working when logged in as non admin user
- Bug Fixed: Directory: Merge should be a background process
- Bug Fixed: Institutions > Statistics > Standard > Add: Student overview does not show dob
- Bug Fixed: Directory > Import: System doesn't allow username to have special characters for email.

### [4.39.1] - 2025-08-18
- Bug Fixed: Institutions > Students > Student Admission > Bulk Student Admission: User receives 404 error 
- Bug Fixed: Administration > System Setup > System Configuration > Auto Generated Candidate ID : Registration number should be displayed according to placeholders.

### [4.39.0] - 2025-08-15
- Implemented: Develop changes to student report to include registration number
- Bug Fixed: Institutions > Import Feature: System is still showing fax column despite having the fax removed from the institutions table
- Bug Fixed: Administration > Communications > Alert Rules: ${guardian.name} & ${grade.name} placeholders do not exist in Student Admission Alert Rules Page
- Bug Fixed: Administration > System Setup > System Configuration > Auto Generated Candidate Number:
- Bug Fixed: Institutions > Statistics > Standard > Add: Report receives a "Error" status.
- Bug Fixed: Reports > Institutions > Add > Feature: Staff: Date of birth column is blank.
- Bug Fixed: Institutions > Appointments > Positions: There is no option to delete an inactive position
- Bug Fixed: Administration > Profiles > Institutions > Profile: Unable to generate

### [4.38.0] - 2025-08-12
- Implemented: Develop changes to the URL variable names in the .env file
- Implemented: Institutions > Academics > Subjects: Changes in Subject should be reflected in Moodle Courses
- Implemented: Develop changes to the .htaccess file to allow read access to log files
- Bug Fixed: Directory > Import: User receives a 404 error.
- Bug Fixed: Institutions > Survey > Forms: Remove up and down arrows which allow user to enter negative values
- Bug Fixed: Reports > Data Quality > Add > Staff with Missing Qualification Report: Institution option field does not have the option to generate the report for all schools.
- Bug Fixed: Report > Institutions > Students: Report is stuck in progress
- Bug Fixed: Reports > Institutions > Add: Some columns have no data
- Bug Fixed: API: new record should not be created when accessing OTP-generate endpoint
- Bug Fixed: Administrations > Security > Permissions > API tab : API Access for Staff Entitlement permission are not available
- Bug Fixed: Develop changes to rename infrastructure attachments to attachments

### [4.37.1] - 2025-08-01
- Bug Fixed: Institutions > Performances > Assessments > Unassign/Exempt page: Retrieve all students regardless if the marks are entered
- Bug Fixed: Administration > Profiles > Students: Left border is not showing
- Bug Fixed: Institutions > Staff > Career > Leave: Entitlements for staff are not showing

### [4.37.0] - 2025-07-29
- Implemented: Develop institution logo placeholder in the student profile feature
- Implemented: Develop a standard report with filters for Reports > Performance > Outcomes
- Bug Fixed: Institutions > Students > Import: Unable to upload a user.
- Bug Fixed: Administration > Profiles > Students: Transcript is showing blank
- Bug Fixed: Institutions > Performance > GPA: Missing GROUP BY condition in one of the subqueries, which caused the calculated GPA to be 0.00
- Bug Fixed: Institutions > Staff > Finance > Bank Account/Salaries: Getting 404 error when adding
- Bug Fixed: Administration > Performance > Outcomes: Name and code are not mandatory fields.
- Bug Fixed: Administration > System Configuration > Themes: Themes for OpenEMIS registration are not showing
- Bug Fixed: Reports > Performance > Add: Report is stuck in progress.

### [4.36.0] - 2025-07-25
- Implemented: Develop a Meals Summary Report
- Implemented: Develop a Meals Details Report

### [4.35.0] - 2025-07-23
- Implemented: 3.05 Add fields for school vision and mission to the institution overview page
- Bug Fixed: Institutions > Survey > Forms > View > Edit: Mandatory text field becomes blank when clicked "save" button when assignee is not selected.
- Bug Fixed: Reports > Surveys > Add > Download: Blank space is displayed instead of "0" in excel report when generating
- Bug Fixed: Institutions > Academic > Programmes > Delete: User gets redirected to another grade when deleting grade 9
- Bug Fixed: Institutions > General > Profiles > Students : Issues with Profiles feature
- Bug Fixed: Institutions > Students: There is no all status filter
- Bug Fixed: Report > Survey > Institutions: Survey questions are not in order
- Bug Fixed: Forgot Password > Reset Password: User receives 404 error
- Bug Fixed: Institutions > Survey > Forms > Edit > Save: After clicking save, user is not redirected back to the view page.

### [4.34.0] - 2025-07-18
- Implemented: Develop a function to generate a candidate number
- Implemented: Develop sync button functions to register students for examinations from OpenEMIS Core to OpenEMIS Exams
- Implemented: Develop changes to installation wizard to use prd cor new database
- Implemented: Develop a new standard report for staff with missing qualifications
- Implemented: Develop changes to docker and docker-compose files for OpenEMIS Core
- Bug Fixed: Administration > System Setup > Custom Field > Infrastructure > Add: The Custom Field dropdown list is not displaying any options, even though custom fields have been configured
- Bug Fixed: Institutions > Messaging: It only send to students and not other roles
- Bug Fixed: Reports > Audits > Users: Modified on has no data
- Bug Fixed: Institutions > Students > Bulk Transfer: There is no selection of start date for the new institution

### [4.33.0] - 2025-07-17
- Implemented: Develop changes to the OpenEMIS temps table to rename the table
- Implemented: Develop departments feature v5 APIs
- Bug Fixed: Administration > System Setup > Configurations > External Data Source > OpenEMIS Core: Add a new field
- Bug Fixed: Institutions > General > Profiles > Students > Download PDF : Report is misaligned when generating in PDF format.
- Bug Fixed: Administration > System Setup > System Configurations > Authentication: There is an extra drop down feature at the top
- Bug Fixed: Institutions > Students > Export: Custom field values are not showing for this dropdown

### [4.32.0] - 2025-07-10
- Implemented: Develop migration script to add table descriptions 
- Implemented: Develop a function to send a custom alert when enrolment status changes
- Implemented: Formatting the notices box text
- Implemented: Develop changes to the staff qualification report to include gender
- Implemented: Develop changes to the institutions table to drop the fax column
- Implemented: Develop changes to the Directory Import Template to include password
- Implemented: 3.14 Add attachments/photos to the institution infrastructure feature 
- Bug Fixed: Institutions > Performances > Assessments > Exempt/Unassign: The current behaviour still allows user to unassign and exempt students with marks.
- Bug Fixed: Institutions > Academic > Subjects > View > Edit:  Changes of un-assigning students were not made when user manually exits the edit page
- Bug Fixed: Institutions > Attendance > Students: Cannot mark absence or late
- Bug Fixed: Institutions > Performance > Assessment > Unassign: It is showing multiple students when unassigned to multiple periods
- Bug Fixed: Administrations > Security > Groups > System Groups > View > List: User receives a 404 error message.
- Bug Fixed: Reports > Staff > Add > Position Summary Report: Displays an error message in the status column
- Bug Fixed: Institutions > Statistics > Standard: Document instantly receives "Error" status when generating statistics

### [4.31.1] - 2025-07-07
- Bug Fixed: Institutions > Academic > Subjects List page : Clicking edit button will cause a 404 error
- Bug Fixed: Administration > Communication > Alert Rules: Staff Employment: Email is not being sent
- Bug Fixed: Institutions > Performance > Report Cards: Total marks are not showing correctly when exempted or unassigned
- Bug Fixed: Administration > Communication > Alert: Retirement warning is not sent
- Bug Fixed: Institutions > Performance > Report Cards: Ordering and GPA start and end date is not showing correctly
- Bug Fixed: Institutions > Performance > Assessments > Exempt/Unassign: Save button doesn't redirect user to exit the edit mode
- Bug Fixed: Directory > Student > Academic : User is not able to sort in ascending or descending order.

### [4.31.0] - 2025-07-01
- Implemented: Develop SMS function
- Implemented: Develop a standard report with filters for Reports > Performance > Assessments
- Implemented: Develop addition of the student role in the Student Admission - Alert Rules
- Implemented: Add history links to the action menu for Institution -> Staff features
- Implemented: Develop functions to remove academic period from infrastructure
- Bug Fixed: Report > Survey > Survey Report: User should be able to select other questions likes staff list and student list
- Bug Fixed: API: Institutions API is not showing only on gy-tvet-trn env
- Bug Fixed: Institutions > Attendance > Staff : Attendance page doesn't display staff.
- Bug Fixed: Institutions > Students > Academic > GPA: Cumulative GPA displays incorrect calculations.
- Bug Fixed: Administrations > System Setup > System Configurations : Themes > Date format is not applied to date picker fields
- Bug Fixed: Institutions > Performance > Report Cards: Develop student report cards placeholder for class rank and grade rank
- Bug Fixed: Directory > Add : User is unable to update username
- Bug Fixed: Institutions > Profiles > Students > Download PDF: The PDF Form is misaligned.
- Bug Fixed: Institutions > Staff > Career > Appraisal > Add > Save : Final Score is incorrect
- Bug Fixed: Administration > System Setup > System Configuration: Adds dropdown search feature
- Bug Fixed: Institutions > Report Cards > Comments > View: Some tabs are not displaying correctly.

### [4.30.1] - 2025-06-26
- Bug Fixed: Institutions > Performance > Assessment > Report: Report is still showing 0,00 even when marks are not entered
- Bug Fixed: Institutions > Performance > Competencies: User is unable to view the competencies he has permissions to

### [4.30.0] - 2025-06-25
- Implemented: Develop a configuration to change the overall mark and total mark in the report card comments feature between academic period and assessment period
- Implemented: Develop change to Reports > Staff to include the option for all statuses
- Implemented: Develop change to Reports > Students to include the option for all statuses
- Bug Fixed: Institutions > Staff > Select > Edit: User receives a 404 error page.
- Bug Fixed: Institutions > Performance > Assessments > Exempt/Unassign: Save button doesn't redirect user to exit the edit mode
- Bug Fixed: Reports > Surveys > Add: Mandatory fields are missing only when save is clicked
- Bug Fixed: Institutions > Institution Statistics > Add: User is not redirected out of edit page once changes have been saved.
- Bug Fixed: Administration > Meals : Errors in Meals feature
- Bug Fixed: Reports > Audits : Excel sheet should show all user roles except for super admin
- Bug Fixed: Institutions > Students > Academic > Risks: The risk showing under students profile is showing incorrect risk
- Bug Fixed: Institutions > Examinations > Results: when viewing results in Institutions > Examinations > Results page, the page does not display all information etc weight, education subject
- Bug Fixed: Administration > Examinations > Results > Import Template: The reference sheet in the import template for Examination Results is empty

### [4.29.1] - 2025-06-23
- Bug Fixed: Institutions > Performance > Assessment > Report: Certain users are unable to download mark sheet & are being redirected to homepage instead when doing so.

### [4.29.0] - 2025-06-20
- Implemented: Develop a change to rename registration number to candidate number
- Bug Fixed: Administration > Profile > Institution: The placeholder populating the attendance data stops at the end of the calendar year
- Bug Fixed: Institutions > Report Card > Comments: Principal are not able to view Principal tab even though permission is given
- Bug Fixed: Administration > Appraisals > Add : User receives a 404 error message when adding options for dropdown field type.
- Bug Fixed: Administration > System Setup > Education Structure > Grade Subjects: Filter glitches out when selecting by grade level.
- Bug Fixed: Institutions > Performance > Report Cards: Tonga macros are not working
- Bug Fixed: Institutions > Performance > Assessments : User is unable to enter student's marks.
- Bug Fixed: Institutions > General > Profiles > Students: User receives a 404 error message when exporting all excel sheets.
- Bug Fixed: Administration > System Setup > Custom Fields > Institutions: Custom fields in field tab not showing in both Institution > Overview and Classes Page
- Bug Fixed: Institutions > Academic > Programmes > Delete: User receives a 404 error message.
- Bug Fixed: Administration > Performance > GPA: It should show GPA system

### [4.28.2] - 2025-06-18
- Bug Fixed: Institutions > Performance > Report Cards > Merge and Download: Report Cards are misaligned when using "Merge and Download", but is align when downloaded individually.

### [4.28.1] - 2025-06-13
- Bug Fixed: Institutions > Performance > Report Cards > Download PDF: Principal placeholder is displaying teacher's name instead of principal
- Bug Fixed: Institutions > Performance > Report Cards: Report doesn't display the correct GPA.

### [4.28.0] - 2025-06-12
- Implemented: Develop changes to contacts for the Add Student / Staff function
- Implemented: Develop placeholders for staff profile
- Implemented: Develop changes to special needs assessments list page
- Implemented: Develop docker and docker-compose files for OpenEMIS Core
- Bug Fixed: Reports > Institutions > Student Attendance Summary: Data is not updated even after running the insert query to update
- Bug Fixed: Institutions > Attendance > Staff > View History Log: User receives a 404 error message.
- Bug Fixed: Administration > System Setup > Risks: User should able to select multiple criteria for risks
- Bug Fixed: Institutions > Academic > Textbooks : System should save list of students in the table
- Bug Fixed: Institutions > Student > Page 3 > Search : User is unable to search for a student
- Bug Fixed: Institutions > Performance > GPA: Buttons aren't being displayed beside the search bar.
- Bug Fixed: Administration > Performance > GPA: User is able to delete GPA without associated records
- Bug Fixed: Administration > Performance > Outcomes > Grading Types > Add: Text Field for "Grading Options" displays a HTML statement.
- Bug Fixed: Reports > Institutions Classes: When exporting institutions class report, the report does not show the custom fields
- Bug Fixed: Institutions > Students: User receives a 404 error message (tested in Government Technical Institute)

### [4.27.0] - 2025-06-05
- Implemented: Develop student report cards placeholder for class rank and grade rank
- Bug Fixed: Institutions > Survey > Forms > View > Edit > Teachers and Staff: User receives a 404 error message when editing.
- Bug Fixed: Institutions > General > Shifts: As a super admin, user is unable to edit/update any existing shifts in the system.
- Bug Fixed: Reports > Institutions > Staff Leave: The column Date From and Date To is not showing any data even though there are leave applied
- Bug Fixed: Reports > Survey > Institutions: Data is not showing for table field answer
- Bug Fixed: Administration > Security > Roles: Unable to reorder the system roles
- Bug Fixed: API: 500 internal server error for file content
- Bug Fixed: Institution > Surveys > Forms: Reduce the width of table question fields in surveys for number
- Bug Fixed: Institutions > Visits > Add: User should be able to add
- Bug Fixed: Institutions > Performance > GPA : Page doesn't change when selecting a different year.
- Bug Fixed: Institutions > Students > Special Needs > Assessments: When searching for assignee in the special needs assessment page, the page does not load the list of users to be selected
- Bug Fixed: Institutions > Students > GPA Tab : Inconsistent Cumulative GPA
- Bug Fixed: The OpenEMIS Core http / https configuration should be dynamic

### [4.26.2] - 2025-05-30
- Bug Fixed: Institutions > Performance > Report Cards : Paddings and Border should follow what is configured in the template
- Bug Fixed: Institutions > Staff > Career > Appraisal > Add > Save: When saving appraisal form, there is a 404 error: array key exists(): Argument #2 ($array) must be of type array, Array Object given
- Bug Fixed: Institutions > Performances > Report Cards : Update assessment marks placeholder to display Exempted and Unassigned accordingly
- Bug Fixed: Administration > Survey > Forms > Rules: Rules are not showing correctly
- Bug Fixed: Administrations > System Setup > Field Options > Students Withdraw Reasons: 404 error when saving
- Bug Fixed: Administration > Communication > Alert Rules: Student number should be student name
- Bug Fixed: Institutions > General > Overview > Export: When exporting for an institution, system exports all institutions instead of the selected institution
- Bug Fixed: Guardians > Academic > Textbooks tab : Page should be retrieving the list of textbook that is given to student

### [4.26.1] - 2025-05-28
- Bug Fixed: Institutions > Students > Pending Admission > Bulk Admission: User receives a 404 error message when transferring students.
- Bug Fixed: Institutions > Surveys > Forms: Survey is getting 404 when saving
- Bug Fixed: Institutions > Dashboard: Staff attendance dashboard should calculate attendance based on time in
- Bug Fixed: Administration > Profile > Students: Subject result should show for assessment configuration and date completed/date started should show

### [4.26.0] - 2025-05-27
- Implemented: Develop changes to student report card generation to include GPA and cumulative GPA

### [4.25.3] - 2025-05-22
- Bug Fixed: Institutions > Performances > Report Cards : Cumulative GPA placeholder is not displaying any values upon generating

### [4.25.2] - 2025-05-21
- Bug Fixed: Institutions > Performance > GPA: GPA is not generated correctly for Easter Summer
- Bug Fixed: Institutions > Performance > GPA > Cumulative GPA : Page displays a 404 error message when generating cumulative GPA.

### [4.25.1] - 2025-05-20
- Bug Fixed: Institutions > Performance > GPA: The 1st GPA configured generates GPA meanwhile the 2nd GPA configured not showing any GPA

### [4.25.0] - 2025-05-20
- Implemented: Add a gender column for student attendance
- Bug Fixed: Institutions > Performances > Assessments: GPA is not calculated correctly

### [4.24.3] - 2025-05-16
- Bug Fixed: Institutions > Surveys/Census > Forms: Questions that have rules implemented is not showing the next question
- Bug Fixed: Institutions > Performances > Assessments: unassign the students from one or all assessment periods
- Bug Fixed: Institutions > Students > Academic > Programme > Edit: The field "Candidate Number" is not showing
- Bug Fixed: Institutions > Surveys/Census > Forms: Answers in survey got removed automatically after entering successfully

### [4.24.2] - 2025-05-15
- Bug Fixed: Institutions > Performance > Report Cards: Grids that are not highlighted is showing

### [4.24.1] - 2025-05-13
- Bug Fixed: Dashboard: User is getting 404 error in dashboard
- Bug Fixed: Institutions > Performance > GPA: The GPA automatically changed when user generate cumulative GPA
- Bug Fixed: Reports > Institutions > Staff Attendance: Error status showing upon generating Staff Attendance report
- Bug Fixed: Institutions > Academic > Programmes: When adding institution grades, the programme selected is not showing the correct grades
- Bug Fixed: Institutions > Students > Visits: Visit feature should be removed

### [4.24.0] - 2025-05-07
- Implemented: Develop placeholders for the Student Profile feature
- Implemented: Develop a new report: Reports > Students > Enrolment Summary
- Bug Fixed: Administration > System Setup > Labels: There is no option to change the label for student Registration Number
- Bug Fixed: Administration > Performance > Report Cards: Placeholder is working on student profile template but not report card template
- Bug Fixed: Institutions > Performances > Assessments: Allow user to assign and unassign a student to an subject/assessment period
- Bug Fixed: Administration > Alert Rules : Email is not sent
- Bug Fixed: Attendance Placeholder under Institution Profile: The dates generated is not showing according to academic period start and end date
- Bug Fixed: Administration > Profile > Students: Showing duplicate records and subject result not showing
- Bug Fixed: Institutions > Students > Academic > Programmes > Transitions: When selecting education programme for student transition, the page gives an error

### [4.23.0] - 2025-04-30
- Implemented: Develop a new Report in the Institution module called Consumables
- Implemented: Develop Institution Timetables feature in Angular v11
- Bug Fixed: Institutions > Academic > Classes: When no shift is selected, the page gives a 404 error
- Bug Fixed: API token signature verification failure issue persists.
- Bug Fixed: Institutions > Students > Import: 404 error when downloading the student import template
- Bug Fixed: Institution > Staff > Import > Download Template: When downloading staff import template, the page give a 404 error
- Bug Fixed: Reports > Students > Outcomes: When generating Outcomes report, the page give an error page
- Bug Fixed: Institutions > Survey > Forms: Pagination is not working
- Bug Fixed: Staff > Training > Courses: Unable to add courses
- Bug Fixed: Institutions > Staff > Import > Import Staff template: Institution Positions column under reference worksheet is empty even though there are active institutions position with no staff assigned
- Bug Fixed: Institutions > Academic > Classes > Export: When exporting class report, the report does not show the custom fields
- Bug Fixed: Directory > View: When clicking on a student account to view, the page gives a 404 error
- Bug Fixed: Institutions > Students: Once the student is successfully added, try navigating back to the Students module from the side menu. The module does not show

### [4.22.0] - 2025-04-28
- Implemented: Develop a Student Admission status to the Alerts Feature
- Bug Fixed: Administration > Profiles > Institutions: Profile generation stuck in progress
- Bug Fixed: Report > Survey > Institutions: Data is not showing

### [4.21.0] - 2025-04-24
- Implemented: Develop changes to the student profile to add a programme code placeholder
- Implemented: Develop an OpenEMIS Core Generate Student Report Cards v4 API
- Implemented: Develop configuration APIs for OpenEMIS Registrations
- Implemented: Develop dedicated OpenEMIS Core Laravel models for API v5
- Bug Fixed: Institutions > Performance > GPA: Report card Overall GPA is not showing correctly
- Bug Fixed: API Token signature could not be verified.
- Bug Fixed: Institutions > Survey > Forms > Edit: When editing survey, other fields which are not filled out yet was filled. This happens only when the survey question field type is text
- Bug Fixed: Institutions > Students > Special Needs > Assessments: Unable to add assessor name
- Bug Fixed: API/v4/users/username/ : Endpoint is not working for admin/administrator
- Bug Fixed: Directory > Students > Academic > Programmes: When clicking on a student's academic records, the page does not navigate to the institution linked to the grade
- Bug Fixed: Institutions > Students > Special Needs > Assessments: Assessor Name and the Comments in the Special Needs Assessments page optional and not mandatory
- Bug Fixed: Administration > System Setup > Labels: Implement the ability to rename Survey Label
- Bug Fixed: Institutions > Students > Add: Student is not found in external search
- Bug Fixed: Reports > Institutions > Classes: When generating report for Institution Classes, the status goes to "Error" status
- Bug Fixed: API: Subject API does not have institution classes ID
- Bug Fixed: Institutions > Finance > Consumables: Consumable should be changed to Consumables
- Bug Fixed: Institutions > Infrastructure > Overview: 404 error when accessing Institution Infrastructure Overview

### [4.20.2] - 2025-04-22
- Bug Fixed: Institutions > Performance > GPA: Cumulative GPA is not able to generate
- Bug Fixed: Institutions > Academic > Classes > Export: 404 error when exporting classes
- Bug Fixed: Administrations > Profiles > Students > Profiles: Data is not showing under Learning Plan worksheet
- Bug Fixed: Administration > System Setup > Labels: There is no education grade labels in Institution Fees page (Institutions > Finance > Institution Fees)

### [4.20.1] - 2025-04-16
- Bug Fixed: Administration > Performance > Competency > Periods > Edit: When editing competency periods, the competency items list are not showing in the option fields
- Bug Fixed: API: API does not return any data
- Bug Fixed: Institutions > Performance > Outcomes > Edit: The word "Comment" is missing
- Bug Fixed: Institutions > Academic > Classes > Edit > Save: The save button when editing classes is unresponsive
- Bug Fixed: Institutions > Students > Special Needs > Assessments: When changing labels for the name "Difficulty" under Student > Special Needs page, the label does not change according to what it is configured

### [4.20.0] - 2025-04-15
- Implemented: Develop an institution profile placeholder to get the attendance for girls and boys for each date will take time
- Implemented: Develop improved security for standard OpenEMIS Core v5 APIs
- Implemented: Develop an API to delete assessment exemptions 
- Implemented: Develop changes to the OpenEMIS Core filesystem 
- Bug Fixed: Institutions > Academic > Classes > Add:  When adding classes, the webhook triggered is only showing institution ID information only
- Bug Fixed: Institutions > Performance > GPA: There is one subject where one of the assessment period is not graded
- Bug Fixed: API/v4/users/email/ : Endpoint is not working
- Bug Fixed: API: Guardian relation API response is not showing guardian
- Bug Fixed: Institutions > Students > Academic > Attendance: Attendance mark for more than one period is not reflecting other periods
- Bug Fixed: Administration-> Training-> Courses: User is getting 404 when adding
- Bug Fixed: Institutions > Staff > Transfer > Cancel button: The page gives the error message: beforeFilter:2871 For Developer: You should put staff ID into query string first
- Bug Fixed: Staff > Training > Courses: Remove the Staff field in the Staff > Training > Courses page
- Bug Fixed: Reports > Institutions > Subjects: Number of Seats column is showing
- Bug Fixed: Institutions > Academic > Programmes: List should be autocomplete
- Bug Fixed: API: When using non admin accounts, user is not able to view responses in institution staff and institution student
- Bug Fixed: Administration > Workflow > Actions > Institutions > Students > Student Enrolment: When adding post event under workflow, the page gives a 404 error
- Bug Fixed: Administration > Performance > Outcomes: Change to Code/Element instead of Code
- Bug Fixed: Institutions > Students > Special Needs > Assessments: When changing labels for the name "Difficulty" under Student > Special Needs page, the label does not change according to what it is configured
- Bug Fixed: Institutions > Academic > Classes: There is an error when selecting a student OpenEMIS ID
- Bug Fixed: Reports > Institutions > Staff Attendance: Some schools never marked their attendance 
- Bug Fixed: Institutions > Academic > Classes > Edit > Save: The save button when editing classes is unresponsive

### [4.19.2] - 2025-04-10
- Bug Fixed: Institutions > Attendances > Students : Insert back triggers for attendance modules
- Bug Fixed: Administrations > Field Options > Staff Position Title: System displays all Staff Position Grade, even though the Staff Position that was saved is Pay Scale 2.
- Bug Fixed: Report Card > Comments: Subject Teacher is not seeing all Subjects that they are teaching
- Bug Fixed: Institutions > Staff > Add: If staff nationality, identity type and identity number is the same as the student being added, the pop-up message does not need to show up  
- Bug Fixed: Reports > Institutions: Institutions: When users have permission to generate the institutions report, the report goes to error status
- Bug Fixed: Institutions > Academic > Classes: When changing labels for homeroom teacher name in Institution Classes page, the label does not change according to what it is configured
- Bug Fixed: Administration > System Setup > Field Options > Special Needs Difficulties: When navigating to Special Needs Difficulties page under Option Fields page, the page gives a 404 error 
- Bug Fixed: Registrations API: Institution API not working

### [4.19.1] - 2025-04-04
- Bug Fixed: Institutions > Report Card > Comments: Report card All Comments permission is not working properly
- Bug Fixed: Institutions > Performance > Assessments: Data is displayed wrongly

### [4.19.0] - 2025-04-03
- Implemented: Develop a new report: Reports > Students > Graduation Summary
- Implemented: Develop changes to swagger documentation for Core v5 APIs to show URL for View/Edit/Delete APIs for models with complex keys
- Bug Fixed: Institutions > Scanned: Showing OpenEMIS ID instead of OpenEMIS ID in view page and export
- Bug Fixed: Institutions > Performance > Report Cards > PDF: There is an issue with the alignment format of PDF report card
- Bug Fixed: Administration > System Setup > System Configuration > Student Admission Age > Edit: When editing Student Admission Age, the page gives a 404 error
- Bug Fixed: Directory: When viewing a student account, the page gives a 404 error
- Bug Fixed: Administration > Security > Groups > View: When viewing any security groups, the page gives a 404 error
- Bug Fixed: API: Getting 404 error when retrieve student report card
- Bug Fixed: Administration > Appraisals > Criteria > Note type question: There is no description box for the note
- Bug Fixed: Directory > Add: The word "undefined" is showing under User Type field when adding users under Directory
- Bug Fixed: Reports > Students > Subjects and Book List: Duplicates showing for Students Subjects and Book List report
- Bug Fixed: Institutions > Students > Add: When adding students that have nationality, identity type and identity number, a pop up message of "User already exists with this nationality, identity type & identity number." is showing
- Bug Fixed: Institutions > Students > Counselling: When user is given permission to view the counselling tab, the counselling tab does not show
- Bug Fixed: Institutions > Performance > Assessments > Subjects column: The number of subjects in Institutions Assessments is not showing the correct number of subjects
- Bug Fixed: Institutions > General > Calendar: When adding Calendar under Administrative module, the Calendar did not show up under Institution Calendar
- Bug Fixed: Email: Attendance Alert Email is showing placeholder instead of data
- Bug Fixed: Directory > Merge: All the records of the merge accounts should be deleted once merge is successful.
- Bug Fixed: Homepage: Cases notification is showing on the workbench for users who are not assignee to the Cases
- Bug Fixed: Administration > Examinations > Students: Getting 404 error when bulk registering
- Bug Fixed: Institutions > Students > Transfer Out > Pending Approval From Sending Institution: When clicking on approve button for student transfer under workflow "Pending Approval From Sending Institution", the page give a 404 error. 
- Bug Fixed: Reports > Institutions > Guardians: When generating Institutions Guardians report, the status goes error
- Bug Fixed: System Configuration > Authentication > Authentication Provider > Other Identity Provider > Edit: When editing authentication identity, the page gives a 404 error

### [4.18.0] - 2025-03-21
- Implemented: Develop changes to security users database table to make email and phone unique
- Implemented: Develop changes to examinations database tables
- Implemented: Develop a placeholder in the student profile feature to generate the candidate number
- Bug Fixed: SAML: After the 1st attempt, the SAML works well but after a second attempt, it becomes unsuccessful and returns
- Bug Fixed: Administration > Meals > Add: When clicking the add button to create meals, the page gives a 404 error
- Bug Fixed: Institutions > Finance > Consumables : Fix Permissions and validations

### [4.17.0] - 2025-03-20
- Implemented: Develop a new External Data Source - OpenEMIS Core in the Administration module to allow OpenEMIS Core to connect to another instance of OpenEMIS Core to retrieve student data
- Implemented: Administrations > Performances > Outcomes > Criteria : Add "Code" to Label feature so that users can rename this text
- Bug Fixed: Institutions > Report Card > Comments: All comments permission not working properly
- Bug Fixed: Institutions > Students > Transfer Out: When transferring students to an only gender school, the system gives an error message of "The selected institution only accepts Female students" or "The selected institution only accepts Male students."
- Bug Fixed: Institutions > Academic > Schedules > Timetables > Timetables: When accessing timetable module, the page navigate to the home page even when permission is given 
- Bug Fixed: API: Staff attendance is not working when using non admin

### [4.16.2] - 2025-03-18
- Bug Fixed: Institutions > Report Card > Comments: Permission for Teachers are not working correctly
- Bug Fixed: Administrations > Performance > Report Cards: GPA placeholder naming should be updated
- Bug Fixed: Reports > Students > Enrollment Summary: When generating Student Enrollment Summary report, the page gives a 404 error
- Bug Fixed: Institutions > Staff > Career : Entitlement is not showing correctly
- Bug Fixed: Directory > Staff/Students/Guardian/Others: Adding new user

### [4.16.1] - 2025-03-17
- Bug Fixed: Administration > Performance > Report Cards: When selecting the generate start and generate end dates to, the system adds one extra day to the selected dates
- Bug Fixed: Institutions > Report Card > Comments: Revert angular 11 changes

### [4.16.0] - 2025-03-17
- Implemented: Change the Criteria field to wrap the text so that the competencies can be fully displayed for users in the Outcome feature
- Implemented: Develop functions for Staff Leave
- Implemented: Increase the character limit count forâ€š Ã„ÃºCodeâ€š Ã„Ã¹ field in the Outcome feature
- Implemented: Develop reports for institutions to take attendance by both period and subject
- Implemented: Develop a new feature in OpenEMIS Core called Consumables
- Bug Fixed: API: Student Admission is not working
- Bug Fixed: Institutions > Survey > Forms: Make the height longer and change back the width
- Bug Fixed: Administration > Performance > Report Cards breadcrumb: When clicking on the "report cards" link at the top menu, the page gives a 404 error
- Bug Fixed: Institutions > Attendance > Students: Import is not working

### [4.15.0] - 2025-03-10
- Implemented: Develop standard OpenEMIS Core v5 APIs based on database tables

### [4.14.0] - 2025-03-07
- Implemented: Develop a function to allow institutions to take attendance by both period and subject
- Implemented: Develop a function to add System Updates emails to Alerts
- Implemented: Develop changes to the student programmes page to add the Candidate Number field
- Bug Fixed: API: When user logins as non super admin, user does not have permission to edit
- Bug Fixed: Administration > Performance > GPA > Add: Start and end date disappear even after inputting
- Bug Fixed: Institutions > Attendance > Staff > Import: When importing staff attendance, the page gives an error
- Bug Fixed: Reports > Students > Students: When exporting Students report, the date of birth column is not showing any data
- Bug Fixed: Administration > System Setup > Field Options > Staff Positions Titles: When editing Staff Position Titles and upon saving, the page gives a 404 error
- Bug Fixed: Institutions > Survey > Forms > Export: When exporting a selected survey, the data in survey is showing all answers for all surveys and all institutions
- Bug Fixed: Swagger: Incorrect API naming standards
- Bug Fixed: Develop changes to the education structure and student subjects page
- Bug Fixed: Reports > Staff > Qualifications: The report goes to Status error
- Bug Fixed: Institutions > Dashboard: When users role are given permission to view Institution Profile Completeness, the Institution Profile Completeness did not appear under their account

### [4.13.2] - 2025-03-05
- Bug Fixed: Unable to login through SAML
- Bug Fixed: Institutions > Performance > Report Cards: Report card is stuck in progress and then it went to error status

### [4.13.1] - 2025-03-04
- Bug Fixed: Login : 404 error when logged in through SAML

### [4.13.0] - 2025-02-28
- Implemented: Develop Automated Enrolment Feature
- Implemented: Add Export button to Student > Academic features
- Implemented: Develop changes to individual student attendance/absence
- Implemented: Develop changes to the Laravel API routes file to add both /API/v4 and /API/v5
- Implemented: Develop Student Behaviour Report
- Bug Fixed: Running command to generate swagger documentation generates error
- Bug Fixed: Administration > Performance > Report Cards: Report card template is not showing even though there is a report card template attached
- Bug Fixed: Administration > Update: Update button should be hidden if the version is the latest
- Bug Fixed: Administration > Performance > Assessments > Templates > Add: User is able to create more than 1 assessment template for one grade
- Bug Fixed: Institutions > Attendance > Staff: When marking attendance for staff on mobile phones, the circle hamburger option is not showing to select the filter (like dates, time, etc.)

### [4.12.0] - 2025-02-25
- Implemented: Develop Users feature APIs by OpenEMIS ID - part 2
- Bug Fixed: Institutions > Students > Undo: There is an error when undoing graduation, the systems navigate to a blank page with the message "beforeFilter:2764For Developer: You should put institution ID into query string first"
- Bug Fixed: Institutions > Survey > Forms: Make the font color black when editing the survey and when editing make the note question fit into the window
- Bug Fixed: Institutions > Students > Academic > Programmes > Transitions: When selecting education programme for student transition, the page gives a 404 error
- Bug Fixed: Institutions > Infrastructures > Assets: When adding assets, the page give a 404 error
- Bug Fixed: Reports > Audits: Security Roles and Permissions: When generating "Security Roles and Permissions" report, the status goes to error
- Bug Fixed: Directory: When updating users information in directory page, the system gives a successful message but the information edited is not reflecting
- Bug Fixed: Institutions > Students > Export: When exporting students report under Institutions, student status is showing student 1 status
- Bug Fixed: Administration > Updates: Update button is missing
- Bug Fixed: Institutions > Performance > Assessments: Super admin account does not have the privilege to edit pass assessments
- Bug Fixed: Homepage > Workbench: The workbench is displaying notifications even though there are none
- Bug Fixed: Institutions > Performance > Report Cards > All Classes filter: When the user selects all classes filter on the report card page, the page navigates back to the home page

### [4.11.0] - 2025-02-19
- Implemented: Develop Guardian feature APIs
- Implemented: Develop Users feature APIs by username
- Implemented: Develop Staff Attendance API
- Implemented: Develop changes to the Nationalities API
- Bug Fixed: Reports > Institutions > Staff Leave: Getting 404 error when generating
- Bug Fixed: Institutions > Performance > Assessments: Certain roles having issues accessing and editing assessments even when permission is given
- Bug Fixed: Administration > System Setup > Education Structure > Grades: When creating grades for previous academic periods, the grades are showing up in the current academic period instead of previous academic periods
- Bug Fixed: Institutions > General > Overview: When adding institution custom field, the custom field is not showing
- Bug Fixed: Administration > System Configuration > Custom Validation: When navigating to Custom Validation page under System Configuration, the page refreshes but goes to Add A New Guardian page under System Configuration
- Bug Fixed: Institutions > Behaviour > Students: The drop-down for classification is showing to the linked on
- Bug Fixed: Institutions > Students > Bulk Transfer: When doing bulk transfer for enrolled students within the same academic period, the next education grade is showing a different grade
- Bug Fixed: Develop enhancements to the Directory import function Part Two: Remove OpenEMIS ID column
- Bug Fixed: Institutions > Appointments > Positions: When accessing Positions page, the page gives a 404 error. 
- Bug Fixed: Reports > Institutions: Institutions: When users have permission to generate the institutions report, the report goes to error status
- Bug Fixed: Administration > Survey > Forms > Rules: User is unable to save the rule
- Bug Fixed: Institutions > Students > Transfer: Student is not transferred to another school even though transfer is completed
- Bug Fixed: Reports > Institutions > Classes: When generating classes report, the report got stuck in progress
- Bug Fixed: Homepage > Workbench: When assignee click on the workflow link to approve institutions positions, the page gives a 404 error

### [4.10.0] - 2025-02-06
- Implemented: Develop Scanned feature
- Bug Fixed: Institutions > Students: When viewing students page, the page gives 404 error
- Bug Fixed: Administration > Performance > Assessments > Templates: When adding assessments, the page give the error message
- Implemented: Develop Student Absence API
- Implemented: Develop Student Absence Webhook API

### [4.9.0] - 2025-02-05
- Implemented: Develop Admissions workflow and custom fields 
- Bug Fixed: Theme API is not working
- Implemented: Develop a function to flag specific students as exempt from specific assessments items - part 3 (API)
- Bug Fixed: Institutions > Performance > Report Cards: Download button is missing
- Bug Fixed: Reports > Institutions > Class Attendance Marked Report: When generating report "Class Attendance Marked Report" and the any filter is selected, the report generated should show data.
- Bug Fixed: Institutions > Students > Export: When exporting students report under Institutions, date of birth, start date and end date and nationality are not showing
- Bug Fixed: Administrations > System Setup > Manuals: Permissions are not working

### [4.8.1] - 2025-02-03
- Bug Fixed: Institutions > Appointments > Positions: Users who have permission to view and add Institutions Position is getting 404 error when viewing the page
- Bug Fixed: 404 error page is displayed but system errors is not showing meaningful error
- Bug Fixed: API: Scanned API is not working
- Bug Fixed: Administration > System Setup > System Configuration: External search identity is giving 404 error
- Bug Fixed: Institutions > Academic > Subjects: When deleting subjects, the page gives a 404 error
- Bug Fixed: Institutions > Classes > Delete function : System displays 404 error message
- Bug Fixed: Institutions > Students > Import: When importing students, the page gives a 404 error
- Bug Fixed: Login > Home: A user in the system gets 404 error when logging in into their account
- Bug Fixed: Institutions > Statistics > Custom: When accessing institutions statistics custom report, the page gives a 404 error
- Bug Fixed: Institutions > Staff > Import: When clicking on the download button for import staff, the page gives a 404 error
- Bug Fixed: Administration > Appraisal > Form > Add Section: When adding section to staff appraisal, the page gives a 404 error
- Bug Fixed: Institutions > Staff > Contacts > Add: when entering email under contacts, the system display an error message of email have to be numeric
- Bug Fixed: Institutions > Students > Add: Naming of OpenEMIS to OpenEMIS
- Bug Fixed: Personal > Attachments: Duplicate types appearing
- Bug Fixed: Institutions > Staff > Add: When assigning staff to an institution and appointing staff as a homeroom teacher, the account page does not reflect the homeroom teacher role
- Bug Fixed: Institutions > Academic > Classes: When viewing classes page, the class teacher and secondary teacher is not showing even though there are teachers assigned
- Bug Fixed: Login page > Change Password page: When users log in for the first time, the system does not prompt user to change password
- Bug Fixed: Directory > Users: When viewing users on directory, the institutions column is not showing even when the institutions column is configured in system configuration

### [4.8.0] - 2025-01-17
- Implemented: Develop Scanned feature API - Part 2
- Implemented: Develop enhancements to the Directory import function
- Bug Fixed: Institutions > General > Overview: After uploading institution logo and clicking on the save button, the page gives a 404 error
- Bug Fixed: Administration > System Configuration > Two Factor Authentication: Getting 404 error when editing
- Bug Fixed: Institutions > Students > Academic > Programmes > Transition: When clicking on the transition button, the page gives 404 error
- Bug Fixed: Institutions > Students > Export: When exporting students report under Institutions, the academic period column is not showing any data/incorrect data
- Bug Fixed: Administration > Examinations > Centres > Invigilators: When adding invigilators, the page does show the added invigilators and it just refreshes. Upon saving, the page show a message that no invigilators was not added
- Bug Fixed: Administration > Examinations > Centres: Unable to link examination
- Bug Fixed: Directory > Add: When adding nationality and identity upon adding students, the Internal Search page does not allow users to click the Next button
- Bug Fixed: Institutions > Surveys > Forms: Remove edit and delete from select for users that are not assignees
- Bug Fixed: Institutions > Staff > Career > Appraisal: When adding "Note" type field under staff Appraisal Form, the "Note" type field is editable upon editing staff Appraisal Form

### [4.7.0] - 2025-01-15
- Implemented: Develop custom fields for the Class feature
- Implemented: Develop an OpenEMIS Core Download Student Report Cards v4 API
- Implemented: Develop extra column in the toilets report to include institution type, institution provider, and institution sector
- Implemented: Develop a configuration to change system edition of Core and School
- Bug Fixed: Home Page: Notices is not showing any notice even though the notices configuration is configured
- Bug Fixed: Administrations > Performance > Report Cards > Processes: The filters should not auto refresh and should be sticking to selected 
- Bug Fixed: Administration > Performance > Assessments: Not able to edit the academic term as the button to academic term is not showing
- Bug Fixed: Administration > System Setup > System Configuration > Authentication: not able to login via SSO Google as the Redirect Uri does not have the 's' in the https://
- Bug Fixed: Adding validation to Scanned feature API: Does not show which mandatory fields are missing
- Bug Fixed: Institutions > Staff > Career > Leave: The leave tab is no longer present

### [4.6.1] - 2025-01-14
- Bug Fixed: Institutions > Staff > Career > Appraisal > Save: A 404 error is showing when saving appraisal
- Bug Fixed: Administration > Examinations > Students > Single Register/Bulk Register: When registering students for examination, there is a 404 error
- Bug Fixed: Administration > Education Structure > Programmes: Unable to add next programme
- Bug Fixed: Forget Password: When you click on the link you back you to the login page.
- Bug Fixed: Directory > Delete: when deleting user in directory page, the page gives a 404 error
- Bug Fixed: Scanned API should allow non OpenEMIS number
- Bug Fixed: Institutions > Students: 404 error when viewing some Institutions students page
- Bug Fixed: Institutions > Performance > Assessments: When clicking on Institutions > Performance > Assessments page, the page gives a 404 error
- Bug Fixed: Scanned feature API : require additional API
- Bug Fixed: Institutions > Staff > Export: The count of staff in Institutions > Staff page is incorrect
- Bug Fixed: Institutions > Students > Add: Special character for the institution name causes the page
- Bug Fixed: Directory: Modified by and created by are showing ID instead of name
- Bug Fixed: Reports > Institutions: Class Marked Attendance: Class Marked Attendance report is stuck in progress
- Bug Fixed: Reports > Institutions: When generating institution report for no staff or students, the status goes to error status
- Bug Fixed: Administration > Data Management > Copy: Unable to copy assessments
- Bug Fixed: Reports > Custom: Reports are stuck in progress
- Bug Fixed: Reports > Students > Students: There is missing data (Date of Birth) when student list is exported (see attachment) from institutions
- Bug Fixed: Develop Institutions Classes/Subjects v4 APIs Part 3
- Bug Fixed: Administrations > Updates : System does not reflect the latest version

### [4.6.0] - 2025-01-06
- Implemented: Develop changes to the Staff Appraisal feature
- Bug Fixed: Administration > System Configuration > Themes: Removes add button
- Bug Fixed: Institutions > Staff > General > Account: The homeroom teacher role is not displaying under the Accounts tab page even though the staff was assigned as a homeroom teacher successfully
- Bug Fixed: Reports > Institutions > Student Absence: Date of Birth column has no data showing
- Bug Fixed: Administration > Field Options > Position Titles > Add: User is getting 404 error
- Bug Fixed: API: Pagination is not working and adds extra response
- Bug Fixed: Administration > System Setup > Education Structure > Grade Subjects: Migration script to update default value of result types to assessments
- Bug Fixed: Develop survey feature in v4 APIs
- Bug Fixed: Administration > Examinations > Centres: Adding as existing institutions
- Bug Fixed: System Setup > System Configuration > Themes: It is not working properly
- Bug Fixed: Reports > Institutions > Students: When downloading the Institution Students report, the page gives an error message
- Bug Fixed: Institutions > Staff: The count of staff in Institutions > Staff page is incorrect
- Bug Fixed: Administration > Updates: When clicking on the update button, the page gives a 404 error.
- Implemented: Update the Attendance Summary Report to use new summary table

### [4.5.0] - 2024-12-26
- Implemented: Develop a field, configuration and placeholder for Cumulative GPA
- Bug Fixed: Institutions > Performances > Report Cards > Download All : This process causes multiple sleep processes on the database
- Implemented: Develop a function to flag specific students as exempt from specific assessments items
- Bug Fixed: Institutions > Performance > Assessments: User cannot be found in the assessment page when added
- Bug Fixed: Administration > Security > Users > Add: When creating users in Administration > Security > Users page, user is able to add user without entering first name, last name and gender as it is not a mandatory field:
- Bug Fixed: Institutions > Dashboard: Attendance dashboard on core does not pick up absences and does not update dashboard
- Bug Fixed: API: Endpoints having issues
- Bug Fixed: Institutions > Staff > Add: When adding an existing staff who have OpenEMIS ID to an institution, the system change the OpenEMIS ID upon adding
- Implemented: Develop Scanned feature API
- Bug Fixed: Administration > Performance > Assessments: Table does not show any associated records
- Bug Fixed: Reports > Institutions > Classes: When generating Institutions Classes report, the status shows 'Error'

### [4.4.1] - 2024-12-16
- Bug Fixed: Institutions > Staff > Edit > Homeroom Teacher: When assigning homeroom teacher to a non-homeroom teacher, the system unassigned the staff
- Bug Fixed: Directory > Import: When importing user in directory, the system does not allow due to the OpenEMIS ID uniqueness issue
- Bug Fixed: Administration > System Setup > Education Systems > Copy: User is able to copy education structure
- Bug Fixed: Reports > Institutions > Student Absence: When generating report for Student Absence, the status goes to Error
- Bug Fixed: Swagger: Updating naming to the correct convention
- Bug Fixed: Institutions > Attendance > Students: Able to mark attendance even though system shows that school is closed
- Bug Fixed: Administration > System Configuration > Themes: User should be able to see the name of the colour
- Bug Fixed: Administration > Scholarship > Recipients > View/Edit page: User should be able to view and edit

### [4.4.0] - 2024-12-05
- Implemented: Develop Timetable APIs
- Implemented: Develop changes to the education structure and student subjects page
- Implemented: Develop changes to remove the api4.yaml file
- Bug Fixed: Institutions > Attendance > Students: Attendance is controlled by add permission instead of edit permission
- Bug Fixed: Institutions > Performance > Assessments: Other education grades assessments are showing even though the institution did not offer that education grades
- Bug Fixed: Institutions > Attachments: The record does not exist
- Bug Fixed: Administrations > System Setup > Manuals: Institution and Report tab has missing permissions
- Bug Fixed: Students > Academic > Programmes: The student academic history is not updated even though student have transferred and enrolled status
- Bug Fixed: OpenEMIS Classroom App: Permissions related API is not working for Assessments
- Bug Fixed: Directory: Duplicate advanced search button
- Bug Fixed: Administrations > System Setup > System Configurations > Themes > Login Page Image: When changing the login page image, the system gives an error 
- Bug Fixed: Unable to install v4
- Bug Fixed: Institutions > Students > Academic > Programmes > Transition: When clicking on the transition button, the page gives 404 error
- Bug Fixed: Institutions > Students > Add: The provided student (1528907855) is added to school provided (Christ Church Foundation) however the confirm button cannot be click
- Bug Fixed: Administrations > Survey > Forms > Rules: The questions listed in rules page is not according to the questions ordered in forms page
- Bug Fixed: Administration > Communication > Alerts Rules: After successfully adding alerts, the method is not showing any data
- Bug Fixed: Swagger: Incorrect API naming standards
- Bug Fixed: Institutions > Reports > Students: When generating student reports for all areas, all institutions and all programmes, the report got stuck in progress
- Bug Fixed: Institutions > Students > Undo > Promoted: 404 error when undoing student promotion

### [4.3.8] - 2024-11-22
- Bug Fixed: Institutions > Attendance > Students: Unable to update absences when using other roles
- Bug Fixed: Institutions > Attendance > Students: Unable to edit attendance due to wrong permissions
- Bug Fixed: Institutions > Attendance > Students: Super role cannot see classes
- Bug Fixed: Institutions > Academic > Textbooks: Getting 404 when adding

### [4.3.7] - 2024-11-15
- Bug Fixed: API : Student assessment POST API does not insert a new record in the table
- Bug Fixed: API : Develop Student Behaviour API as the existing Behaviour API fetches Staff Behaviour API

### [4.3.6] - 2024-11-14
- Bug Fixed: Administration > System Setup > Field Options: Getting 404 when adding
- Bug Fixed: Institutions > Staff > Career > Appraisal: Unable to add new appraisals
- Bug Fixed: Student Behaviour POST/GET API is not working
- Bug Fixed: Student Attendance POST API should insert a record in student attendance marked records table
- Bug Fixed: Administration > System Setup > Label: Label is not showing for all add student and add staff page for OpenEMIS ID
- Bug Fixed: System errors are not logged
- Bug Fixed: Directory/Institutions > Students > Guardian > Add: When adding guardian to student account, user is able to add oneself(ex. student) as a guardian.
- Bug Fixed: Institutions > Academic > Feeders > Outgoing: "The record does not exist" should be BLUE
- Bug Fixed: Login Page: When entering incorrect username/password for 2FA login, the page navigate to OTP page
- Bug Fixed: Institutions > Students/Staff > Identities: Develop a preferred identity type
- Bug Fixed: Institutions > Students: When doing transfer for enrolled (repeater) student, the status enrolled (repeater) does not follow to the next institution
- Bug Fixed: Institutions > Student > Student1 > Academic > Subject: Total marks not updated correctly

### [4.3.5] - 2024-11-07
- Bug Fixed: Administrations > Data Management > Archive : Archive is not working in version 4
- Bug Fixed: Institutions > Staff > Add: When adding new positions to Appointment > Positions, user is unable to add staff to new positions
- Bug Fixed: Institutions > Surveys > Forms: User is not able to view any survey
- Bug Fixed: Administrations > Field Options > Student Behaviour Categories: Remove Student Behaviour Classification
- Bug Fixed: Administration > Surveys > Forms: Unable to edit forms
- Bug Fixed: Survey > Form > Questions: When adding survey questions without selecting the question field type, the system allow to save the question
- Bug Fixed: Survey > Form > Questions: When selecting the option on validation rule, the 'Is Mandatory' and 'Is Unique' field disappear
- Bug Fixed: Institutions > Staff > Edit: Change of Start Date: There is 404 error when approving staff start date
- Bug Fixed: Infrastructure > Overview: If user key in the same size as building when adding floor, they are not able to proceed
- Bug Fixed: Administration > Communications > Alert Rules: Update email message format
- Bug Fixed: Student/Staff Transfer In/Out : Upon saving the workflow, Auto-assign does not update the assignee based on the Security Roles configured in the workflow.
- Bug Fixed: API: /API/v4/users include user contacts data
- Bug Fixed: Institutions > Surveys > Forms: When user updates the same question on different repeaters, both are updated
- Bug Fixed: Reports > Surveys: User should be able to generate report when student list and staff list are used
- Bug Fixed: Administration > Survey > Forms: When selecting the number of records to be displayed on the current page, the page does not update to the selected number of records

### [4.3.4] - 2024-10-30
- Bug Fixed: Administrations > System Setup > System Configurations : Pagination and Displaying rows should be at the bottom of the list page
- Bug Fixed: Institutions > Academic > Classes: User is unable to view and edit
- Bug Fixed: Administration > Appraisals: Unable to add slider
- Bug Fixed: Institutions > Academic > Schedules > Timetables: when accessing timetable module, the page navigate to the home page even when permission is given
- Bug Fixed: Institutions > Students > Bulk Transfer: Getting 404 error 
- Bug Fixed: Students/Staff: Removes the failed login and email from overview page
- Bug Fixed: Reports > Audits > Last Login: When generating Last Login report, the page navigates to 'Page not working'
- Bug Fixed: Institutions > Students > Export: There is no email data (email column) showing in the export file
- Bug Fixed: Institutions > Infrastructure > Overview > Edit: User should be able to edit start date
- Bug Fixed: Guardian > Student Health: Getting 404 error when opening module
- Bug Fixed: Administration > Communications > Alert Rules: When alert for student attendance - absent is already configured and email is already input in the user information, there is no email alert received
- Bug Fixed: Administration > System Setup > Label: OpenEMIS ID is not showing for add staff and add student
- Bug Fixed: Administration > System Setup > Academic Period: If child period is current, parent period should be current 
- Bug Fixed: Guardian > Academic > Classes/Behaviours/Competencies/Textbooks/Houses: Getting 404 error
- Bug Fixed: Institutions > Staff > Career > Appraisals: Increase character length
- Bug Fixed: Institutions > Staff > Transfer: Whenever user go through different workflow for staff transfer a 404 error will show but changes is changed successfully
- Bug Fixed: Institutions > Students > Add: Does not go summary page
- Bug Fixed: Login Page > Login via Google SSO: When login in via google SSO, the page gives an error message
- Bug Fixed: Institutions > Students > Health: When inputting student height and weight, the system gives error message "Height is more then maximum height." or "Height is more then maximum weight." even though there is no configuration.
- Bug Fixed: Administration > System Configuration > Student Report Card: Config should be moved to Attendance instead
- Bug Fixed: Institutions > Staff > Career > View : Staff position title is not showing the correct data
- Bug Fixed: Administration > System Setup > Labels: No labels to allow user to configure the naming of "Total Marks" in the assessments page (Institutions > Performance > Assessments
- Bug Fixed: Administration > Survey > Forms > Status Tab: When the date of the status is no longer the current date, the edit button is still showing
- Bug Fixed: Update Google Analytics Code in OpenEMIS core
- Bug Fixed: Institutions > Academic > Programmes: Subjects are showing even though no subject is configured under Education Structure in Administration > System Setup > Education Structure page

### [4.3.3] - 2024-10-21
- Bug Fixed:  Summary: The page isn't redirecting properly
- Bug Fixed: Institutions > Performances > Report Cards : System should retain the GPA and the Report card in the new Class
- Implemented: Develop an API for student transfer initiation and status
- Bug Fixed: Administration > Security > Users: Moodle log should show correct response and Moodle should show the users that are created
- Bug Fixed: Administration > System Setup > Education Structure: menus should be in a logical order
- Bug Fixed: Institutions > Transport > Trips: It is showing other Institution trips
- Bug Fixed: Administration > Survey > Forms: When the number of displayed records is selected on current page, the records does not follow when navigating to another page
- Bug Fixed: API: Timetable component/schedules/timetables/1/lessons (API name) need to add few keys in API
- Bug Fixed: Personal > Scholarship: Student is able to successfully apply scholarship
- Bug Fixed: Institutions > Overview > Export: Bugs related to V4 deployment
- Bug Fixed: Institutions > Students > Add: User should be able to save when transferring
- Bug Fixed: Administration > Security > Roles > Guardian tab: There is no permission to view Students Health under Guardian tab
- Bug Fixed: Administration > Workflows > Actions: When saving a workflow action, the page gives 404 error
- Bug Fixed: Institutions > Appointments > Positions > Import: Update template to remove position grade and homeroom teacher
- Bug Fixed: Institutions > Appointments > Positions > Add: When adding Institutions Positions, the position number generation is not in order

### [4.3.2] - 2024-10-02
- Bug Fixed: Errors and Warnings showing up when running migrations 
- Bug Fixed: Institutions > Students > Pending Transfer Out > Bulk Student Transfer Out: When doing bulk transfer student, the page gives a 404 error 
- Bug Fixed: Administration > Appraisals: 404 error occurs
- Bug Fixed: Institutions > General > Overview > Edit: Allow user to turn on and turn off this validation on address
- Bug Fixed: Administration > Communication > Alerts: Adds "Never" to stop notifications
- Bug Fixed: Institutions > Performance > Report Card > View PDF/Download PDF: When downloading pdf, the report card is showing hidden columns and rows even when there is excel formula input to not show hidden columns or rows
- Bug Fixed: Institutions > Students > Academic > Textbook: Textbox is showing
- Implemented: Develop an option to allow multiple external data source: Learning Management System - including "Moodle"
- Bug Fixed: Institutions > Academic > Feeders > Outgoing > Edit: Page not showing correctly
- Bug Fixed: Institutions > Staff > Career > Positions: The staff position grade name for staff position is showing ID instead of the staff position grade name
- Bug Fixed: Institutions > Academic > Subjects: Table is missing when adding same subject name

### [4.3.1] - 2024-09-30
- Bug Fixed: Forget password should be working
- Bug Fixed: Institutions > General > Overview > Edit: When editing institution overview information, the system shows an error message but not indicating where is the error
- Implemented: Develop solutions to update composer components
- Bug Fixed: Login Page: The screen did not change to OTP when 2FA login authentication is enabled
- Bug Fixed: Directory: Unable to search for users and pagination is not working
- Bug Fixed: Guardian > General > Overview: Remove Guardian tab and add edit button back
- Bug Fixed: Administration > Security > Groups: No associated records are displayed when the user wants to delete Institutions
- Bug Fixed: Institutions > Staff: User can delete position that is still active though it cannot be deleted Part Two
- Bug Fixed: Institutions > Students > Export: When exporting students report, the name of students is only showing first and last name
- Bug Fixed: Administration > System Setup > Education Structure: When using the copy feature (administration > data management > copy) to copy education structure, the data is not showing even when there is a record and successful message that data was copied
- Bug Fixed: Directory  > Professional > Qualification: When editing staff qualification under Directory module, the page gives an error without indicating what is the error
- Bug Fixed: Institutions > Attendance > Students: No scheduled class button should only filter the period that it is in
- Bug Fixed: Administration > Field Options > Student Behaviour Categories: Order is placed wrongly
- Bug Fixed: Administration > System Setup > System Configuration > Webhooks: Staff create and Institution create are not triggering the webhook
- Bug Fixed: Administrations > Survey > Questions tab : Params field in Add and Edit page

### [4.3.0] - 2024-09-24
- Bug Fixed: System should be fetching SMTP details from config/app_local.php
- Bug Fixed: Survey App: Code is missing in latest master part 3
- Implemented: Develop Institutions Classes/Subjects v4 APIs Part 2
- Implemented: Develop changes to the theme feature convert the color textbox to a dropdown
- Bug Fixed: Institutions > Overview > Edit: Dropdown is showing as unique
- Bug Fixed: Guardian > Academic > Behaviour: Getting 404 error and getting multiple no records when going to Overview page
- Bug Fixed: Institutions > Performance > Report Cards: User is unable to generate report cards
- Bug Fixed: Institutions > Students > List > Import: Import button not working
- Bug Fixed: Institutions: List page display 200 records per page is not working
- Bug Fixed: Institutions > Profiles > Institutions: User is unable to generate
- Bug Fixed: Directory > Students > Academic > Behaviours: Page is not loading
- Bug Fixed: Institutions > Staff: When using the Arabic interface, staff list is not showing despite there is staff in the institution 
- Bug Fixed: Reports > Institutions > Institution Positions: When generating Institution Positions report, the report goes to error status
- Bug Fixed: Administrations > System Setup > Field Options : There should not be a validation on Contact Type name
- Bug Fixed: Update column name "repeat" to "trip repeat" to avoid using MySQL reserved keyword


### [4.2.1] - 2024-09-11
- Bug Fixed: Administration > Security > Roles: Permission is loading very long
- Bug Fixed: Administrations > System Setup : Functions that breaks Part 2
- Bug Fixed: Personal > General: No record is not found is missing
- Bug Fixed: When system session has ended, user should go back to login page
- Bug Fixed: Administration > Data Management > Copy: 404 error when clicking save when copying the infrastructure data
- Bug Fixed: Institutions > Academic > Subjects: When assigning student to a subject, the system shows a successful message but upon editing back, the student is showing as unassigned
- Bug Fixed: Institutions > General > Calendar: Page is unable to load
- Bug Fixed: Administration > Profile > Classes: Report queue is missing from Administration > Profile > Classes
- Bug Fixed: Institutions > Academic > Houses: Export giving 404 error
- Bug Fixed: Institutions > Messaging: Send should be sent instead

### [4.2.0] - 2024-09-06
- Implemented: Develop APIs for student attendance archive
- Implemented: Develop a default Laravel page for OpenEMIS Core
- Bug Fixed: Administration > Performance > Report Cards(Bahamas): Delete should check against associated records
- Bug Fixed: Institutions > Performance > Assessments > Reports: Assessment Report generation did take awhile however, report did got generated v4

### [4.1.7] - 2024-09-04
- Bug Fixed: Survey App: Code is missing in latest master

### [4.1.6] - 2024-09-04
- Implemented: Develop Workbench feature v4 APIs - Part 2
- Bug Fixed: Administration > Calendar: Institution Shift ID should not appear
- Bug Fixed: Develop system validations for v4
- Bug Fixed: Reports > Surveys > Surveys Report: User should be able to generate report when repeater is used
- Bug Fixed: Institutions > Staff > Transfer: Whenever user go through different workflow for staff transfer a 404 error will show but changes is changed successfully
- Bug Fixed: Administration > Performance > Assessment(Bahamas): User should be only able to delete records if there are no associated records
- Bug Fixed: API: Need full file name with the URL to let us download the file

### [4.1.5] - 2024-09-02
- Implemented: Develop changes to add Education Subject column to the existing Institution Subjects report
- Bug Fixed: Personal > Cases > View page : Missing Add comment button
- Bug Fixed: Administration > Survey > Forms > Rules: Rule page should be showing and can create rules and sections
- Bug Fixed: Administration > Performance > Report Cards(Bahamas): Getting 404 error when adding, viewing, editing and deleting
- Bug Fixed: Reports > Survey > Institution: Survey should not include repeater, student list and staff list
- Bug Fixed: Institutions > Students > Add(Automation): Unable to detect element in automation
- Bug Fixed: Institutions > Performance > Assessments(Bahamas): PDF and Report getting 404 error

### [4.1.4] - 2024-08-28
- Implemented: Changes to the Administration > System Setup > APIs > Credentials page
- Implemented: Develop additional advanced search filters
- Implemented: Develop changes to all new v4 APIs to include Swagger annotations in API file headers
- Bug Fixed: Institutions > Staff > General > Comments: Unable to load page
- Bug Fixed: Institutions > Performance > Assessments(Bahamas): Page is not loading
- Bug Fixed: Administration > Security > Roles: Confirmed that user do not have edit permission for both roles
- Bug Fixed: Institutions > Performance > Outcomes: Page kept loading
- Bug Fixed: Institutions > Report Card > Comments: Getting error and comments are not loaded

### [4.1.3] - 2024-08-23
- Bug Fixed: Institutions > Students/Staff > Add: Confirmation should validate credentials
- Bug Fixed: Administration > System Setup > Academic Periods: Academic period code and name can be a duplicate
- Bug Fixed: Institutions > Academic > Houses(Automation): Page is not loading
- Bug Fixed: Directory > Students > Academic: Page is not loading
- Bug Fixed: Institutions > Staff: The gender filter on the staff page dashboard is displaying incorrect numbers
- Bug Fixed: Administration > Performance > Assessment(Bahamas): Getting 404 error when adding, viewing, editing and deleting
- Bug Fixed: Institutions > Performance > Report Cards(Bahamas): Getting 404 error and GPA not generated
- Bug Fixed: Administration > Workflow > Action Tab > Selecting workflow route filters: There is an issue when selecting filters for workflow actions
- Bug Fixed: API showing invalid date format
- Bug Fixed: Institutions > Students > Edit: User is unable to edit

### [4.1.2] - 2024-08-16
- Bug Fixed: Institutions > Statistics > Standard > Student Attendance Summary Report: When generating report for Student Attendance Summary Report under Institutions Statistics, the report is showing other institutions
- Bug Fixed: Administration > Training > Session > Evaluators: Evaluators not appearing when added
- Bug Fixed: Administration > System Setup > Field options: Page is unable to load
- Bug Fixed: Institutions > Appointment > Positions: Position is not arranged in order desc(based on position no)
- Bug Fixed: Institutions > Students > List > Promote Button: Unable to save
- Bug Fixed: Administrations > System Setup : Functions that breaks in Education Structure
- Bug Fixed: API : Issues on student attendance page
- Bug Fixed: Administrations > System Setup : Functions that breaks in Risks
- Bug Fixed: API Changes from Jordan
- Bug Fixed: Administrations > Security > Role: 404 error when Accessing Administrations > Security > Role page under his account
- Bug Fixed: API-Changes to users API
- Bug Fixed: Implement API Security by Role Part Two
- Bug Fixed: Administrations > Survey > Forms > Edit: When adding section, it does not show the section even when system gives a successful message
- Bug Fixed: Administrations > Security > Roles: When adding security roles, system shows successful message but newly added record is not showing
- Bug Fixed: Administrations > Security > Roles > User Roles: User roles are showing the roles as system roles when logging in as non super admin

### [4.1.1] - 2024-08-07
- Bug Fixed: Guardian > Student > Academic(Automation): User is getting 404 error
- Bug Fixed: Guardian > Student > Academic(Automation): Behaviour showing internal server error
- Bug Fixed: API : Issue in Themes API
- Bug Fixed: Institutions > Staff > General: Tab should be showing and able to view, edit and delete and export
- Bug Fixed: Reports(Automation): Page is unable to load
- Bug Fixed: Administration > Attendance > Status(Automation): Page is not loading
- Bug Fixed: Institutions > Academic > Classes(Automation): Page is not loading
- Bug Fixed: Institutions > Academic > Subject(Automation): Page is not loading
- Bug Fixed: Institutions > Examinations > Results(Automation): Page is not loading
- Bug Fixed: Institutions > Statistics > Standard(Automation): Page is not loading
- Bug Fixed: Institutions > Students > Academic > Behaviours(Automation): Page is not loading
- Bug Fixed: Personal > Student > Academic > Tabs(Automation): Tabs all not showing
- Bug Fixed: API: Jordan changes
- Bug Fixed: Survey App: Unable to login to DMO TST core v4
- Bug Fixed: Reports > Surveys: Report is getting error status
- Bug Fixed: Survey App: Unable to download and upload survey
- Bug Fixed: Institutions > Students > Academic > Absences(Automation): Page is not loading
- Bug Fixed: Survey App: Unable to create survey
- Bug Fixed: Reports > Surveys: Area name should be filtered by area level and report should work when generated by region, district and country

### [4.1.0] - 2024-07-24
- Implemented: Develop Meals feature in Angular v11
- Implemented: Develop authentication function from Angular v11 to v4 APIs
- Implemented: Apply OpenEMIS Style Guide v11 to OpenEMIS Core
- Bug Fixed: Integrate existing API to use the base URL that is provided in Login API
- Bug Fixed: Reports(Automation) Part Two: Page is unable to load
- Bug Fixed: Administration > System Setup(Automation): Page is unable to load
- Bug Fixed: Workbench(Libya): Workbench is empty even though there are pending survey issues

### [4.0.13] - 2024-07-18
- Bug Fixed: Fix for PHP 8.3 changes

### [4.0.12] - 2024-07-17
- Bug Fixed: Administration > Survey > Forms > Rules: Internal server error
- Bug Fixed: Institutions > Staff > Add Page: Dropdown for Nationality and gender is not populated
- Bug Fixed: Institutions > Attendances > Students: Filters are not populated. Students are not showing
- Bug Fixed: Institutions > Staff > General > Contact: Unable to load page
- Bug Fixed: Institutions > Appointments > Positions : Upon clicking view Positions, system returns 404 error
- Bug Fixed: Administration > Survey > Forms: Number validation is not working
- Bug Fixed: Directory: Unable to load page
- Bug Fixed: Institutions > General > Map > Export: User is unable to export
- Bug Fixed: Administration > System Setup > Custom Fields: Page is not loading

### [4.0.11] - 2024-07-16
- Bug Fixed: Administration > System Setup > System Configuration: Display records is jumbled up
- Bug Fixed: PHP 8.0(Administration > Security > Users)- Cannot search for student and staff
- Bug Fixed: (PHP8.0)Institutions > Survey > Forms: User is unable to save survey answers with validations

### [4.0.10] - 2024-07-12
- Bug Fixed: Administration > Surveys > Forms > Filters: Other permissions are disabled
- Bug Fixed: PHP 8.0: Pages cannot load Part three
- Bug Fixed: PHP 8.0: Login as Principal and access and edit survey
- Bug Fixed: (PHP8.0)Institutions > Survey > Forms: Edit not present in list page
- Bug Fixed: (PHP8.0)Administration > Surveys > Forms: Download getting internal server error
- Bug Fixed: (PHP8.0)Institutions > Survey > Forms: User getting 404 when saving survey
- Bug Fixed: (PHP8.0)Institutions > Survey > Forms: User getting blank page when first login user

### [4.0.9] - 2024-07-11
- Implemented: Develop changes to API for attendance import template
- Bug Fixed: Login : When logged in as Arabic, system switches back to English after navigating to another page
- Bug Fixed: Institutions > Surveys > Forms: Repeater Form and Staff List are not showing correctly
- Bug Fixed: Administration > Survey > Forms: User is unable to view, edit and delete and save
- Bug Fixed: PHP 8.0: Pages cannot load
- Bug Fixed: PHP 8.0: Pages cannot load Part two

### [4.0.8] - 2024-07-10
- Bug Fixed: Institutions > Staff > Career > Leave: When applying for leave for staff for the previous academic period, the page got refreshed upon selecting the assignee
- Bug Fixed: Administration > Surveys > Forms > Filters/Recipient: When giving permission for user to view Survey Filters and Recipients, the user is not able to see it in their account
- Bug Fixed: Administration > Security > Roles > Permissions: It does not show security role name and cannot save
- Bug Fixed: Personal > Student > Academic(Automation): Showing blank page for all tabs
- Bug Fixed: Institutions > Surveys > Forms: Student list is not showing correctly
- Bug Fixed: 404 error page is displayed but system errors is not updated

### [4.0.7] - 2024-07-09
- Implemented: Develop APIs for student attendance import, export, no scheduled and class
- Bug Fixed: Administration > System Setup > Custom Fields > Institution/Student/Staff/Infrastructure: The phrase is "Should not be lesser than"
- Bug Fixed: Administration > Profiles > Students: PDF Template not formatted correctly
- Bug Fixed: Personal > Staff > Career > Institution Curricular(Automation): User is getting blank page
- Bug Fixed: Institutions > Students > Academic > Programmes(Automation): It should show Student Name - Tab Name
- Bug Fixed: Administration > Surveys > Forms : Sections are not appearing in Question tab when viewed

### [4.0.6] - 2024-07-08
- Implemented: Develop changes to API for meals import template
- Bug Fixed: Institutions > Students > List > Overview: Custom fields are not showing
- Bug Fixed: Institutions > Academic > Subjects: Added subjects not showing unassigned students and export is not showing correctly
- Bug Fixed: 404 error page not displayed and debug not working

### [4.0.5] - 2024-07-08
- Bug Fixed: Institutions > Performance > Report Cards > Merge and Download PDF: When merging and downloading PDF for students report card, the page gives a 404 error.
- Bug Fixed: Institutions > Staff > Career > Attendance(Automation): User is getting blank page Part 3
- Bug Fixed: Administrations > Surveys > Forms > Filters/Status : Feature returns blank page
- Bug Fixed: Institutions > Surveys > Forms : Questions configured in Survey Forms are not showing

### [4.0.4] - 2024-07-05
- Bug Fixed: Institutions > Students > Add(Automation): Unable to add students by OpenEMIS or Identity Number
- Bug Fixed: Institutions > Students > Guardian > Add: Relation type is empty
- Bug Fixed: Institutions > Performance > Assessment > View: Edit button is missing
- Bug Fixed: Administration > Security > Roles > Permissions: User is unable to see permission page
- Bug Fixed: Institutions > Staff > List > Edit(Automation): When saving, user is getting blank page
- Bug Fixed: API : Institution Positions endpoint are missing required data
- Bug Fixed: Institution > Utilities > Telephone(Automation): User is getting blank page
- Bug Fixed: Administrations > System Setup > System Configurations > System : Changes in System
- Bug Fixed: API: APIs are not working properly
- Bug Fixed: Personal > Staff > Career > Appraisals: Showing blank page
- Bug Fixed: Institutions > Staff(Automation): User is getting blank page Part 2
- Bug Fixed: Administrations > System Setup > System Configurations > Themes : Login Page is not updated with the configured settings for themes.

### [4.0.3] - 2024-07-02
- Implemented: Develop changes to all existing v4 APIs to include Swagger annotations in API file headers
- Implemented: Develop changes to all existing v4 APIs for parameter and response behaviour
- Bug Fixed: Institutions > Attendance > Students: User is able to mark attendance for inactive school
- Bug Fixed: Institutions > Messaging > Edit: The page give 404 error.
- Bug Fixed: Directory > Student/Staff > Health/Special Needs: User is unable to add
- Bug Fixed: API: User is not getting "mark" key in response
- Bug Fixed: Institutions > Infrastructure > Overview > Floor > Add: When adding floor, they face a 404 error.
- Bug Fixed: Administration > Survey > Forms: 404 error when deleting the survey even though there are no associated records
- Bug Fixed: Institutions > List > Add: User is unable to add institutions
- Bug Fixed: Institutions > Attendance > Students(Automation): Students are not appearing
- Bug Fixed: Institutions > Students > Academic > Classes: Homeroom teacher and secondary not populating
- Bug Fixed: Institutions > Students > Academic > Subjects: Record is not added and teacher column is empty
- Bug Fixed: Institutions > Students > General > Overview > Export(Automation): User is getting blank page
- Bug Fixed: Administration > Profile > Institution: User should be able to generate or generate all
- Bug Fixed: Institutions > Schedules > Timetable > Timetable tab: Timetable not showing
- Bug Fixed: Administration > Security > Users: The page gives 404 error when creating users in Core
- Bug Fixed: Institutions > Students > Academic > Report Cards(Automation): Getting blank page
- Bug Fixed: Personal > Staff > Timetables(Automation): Getting blank page(Login as super role)

### [4.0.2] - 2024-06-27
- Bug Fixed: OpenEMIS Core Training v4 APIs is not working due to changes in table structure
- Bug Fixed: API: When retrieving the institution schedule timetable using API v4, it gives a 404 error status
- Bug Fixed: Institutions > Attendance > Staff: Late is not showing correctly
- Bug Fixed: Institutions > Performance > Report Cards(Automation): User should be able to generate report cards
- Bug Fixed: Institutions > Report Cards > Comments: User should be able to view and edit homeroom teacher, Principal and subject teacher tabs
- Bug Fixed: Administration(Automation): User is getting blank page and left menu not collapsed part two
- Bug Fixed: Institutions > Staff(Automation): User is getting blank page
- Bug Fixed: Institution > Finance > Institution Fees(Automation): User is getting blank page
- Bug Fixed: Personal > General > History(Automation): Left menu is not collapsed
- Bug Fixed: When running "composer dump-autoload", having error
- Bug Fixed: Institutions > Attendance > Students: No scheduled class button is taking very long to load and the query takes a long time to run.
- Bug Fixed: Institutions > Attendance > Students(Automation): Login as homeroom teacher and attendance is not showing
- Bug Fixed: Meals Benefits API-Not received and none should not have mandatory meal benefits for import

### [4.0.1] - 2024-06-24
- Implemented: Develop a PHP file to display the server IP address
- Implemented: Develop OpenEMIS Core Assessment v4 APIs
- Implemented: Develop APIs for meals import and export
- Bug Fixed: Report > Staff: When selecting Area Level which is not All Area Level, the report is stuck in progress
- Bug Fixed: Institutions > General > Map: User is able to delete institution while deleting map
- Bug Fixed: Institutions > Students(Automation): Promote, Graduate, Repeat should work
- Bug Fixed: Institutions > Students > Export: Export is giving blank page
- Bug Fixed: Institutions > Students > General: Showing Avory Primary School instead of the student itself: wq
- Bug Fixed: Institutions > Performance > Competencies: User should be able to edit
- Bug Fixed: Personal > History tab(Automation): It should collapse the left menu
- Bug Fixed: Report > Examination > Add(Automation): Going blank page
- Bug Fixed: Administration(Automation): User is getting blank page and left menu not collapsed
- Bug Fixed: Institutions > Students(Automation): There is no tabs to select from the top menu
- Bug Fixed: Institutions > Students > Promote Button: Next class is not showing in core
- Bug Fixed: Report > Survey > Add(Automation): Getting blank page

### [4.0.0] - 2024-06-18
- Bug Fixed: Update existing APIv4 for Student attendance Toolbar functions
- Bug Fixed: Update existing APIv4 for Student Assessment Toolbar functions
- Bug Fixed: Institutions > Contacts > Institutions: User is unable to open the page
- Bug Fixed: Institutions > Contacts > People > View: Page is empty
- Bug Fixed: Administration > Profile > Institution: Cannot download report
- Bug Fixed: Institutions > Attendance > Staff: Day is not appearing and buttons are not working
- Bug Fixed: Institutions > General > Shift: When adding for other institution, owner is not filtering for other institution
- Bug Fixed: Institutions > Academic > Programmes > Export: Report is empty
- Bug Fixed: Institutions > Schedules > Interval > Add: Getting blank page when adding intervals
- Bug Fixed: Institutions > Academic > Textbook: Showing blank page
- Bug Fixed: Institutions > Academic > Houses > Add: User and staff are empty
- Bug Fixed: Institutions > Students/Staff > Dashboard: Dashboard module is missing
- Bug Fixed: Institutions > Students > Account > Edit: User should be able to edit and success message should return
- Bug Fixed: Institutions > Students > Academic: Academic module is not working and giving blank page
- Bug Fixed: Institutions > Staff > General > Nationalities: User is unable to add Nationalities

### [3.112.2] - 2025-02-18
- Bug Fixed: Forget Password: When you click on the link you back you to the login page.
- Bug Fixed: Institutions > Performance > Assessments : Issues with marks for transferred students
- Bug Fixed: Reports > Students > Students Out of School: Reports stuck in progress
- Bug Fixed: Institutions > Performance > Assessments: Super admin account does not have the privilege to edit pass assessments
- Bug Fixed: Reports stuck in progress
- Bug Fixed: Institutions > Performance > Report Cards > All Classes filter: When the user selects all classes filter on the report card page, the page navigates back to the home page
- Bug Fixed: Institutions > Students: When viewing some students account, the page gives 404 error
- Bug Fixed: Login Page: When entering incorrect username/password for 2FA login, the page navigate to OTP page
- Bug Fixed: Institutions > Staff > Edit > Change in FTE: When changing staff FTE, system add an end date to the position but staff is still assigned in the institution
- Bug Fixed: Reports > Students > BMI Status Report: When generating report for BMI Status Report, the report does not show any data even though there is data showing on the system
- Bug Fixed: Institutions > Performance > Assessments: When transferring students, the assessment marks which was from previous school wasn't reflected in the new school
- Bug Fixed: Institutions > Students > Export: When exporting students report in Jordan UAT, the page takes a long time and does not generate it at all
- Bug Fixed: Institutions > Performance > Assessments : Assessment Period Weight is not updated correctly. 

### [3.112.1] - 2025-01-28
- Bug Fixed: Institutions > Performance > Assessments: Not able to see assessments even though assessment periods are configured
- Bug Fixed: Institution > Staff: Some staff is showing duplicates
- Bug Fixed: Reports > Custom : When generating custom report, the timestamp is showing incorrect timing for started on and completed on
- Bug Fixed: Institutions > Staff > Export: The count of staff in Institutions > Staff page is incorrect
- Bug Fixed: The login process takes a noticeable amount of time before the user is authenticated and redirected to the dashboard.
- Bug Fixed: Administration > Performance > Assessment Periods > Edit > Save: In Jordan UAT, when editing assessment periods and upon saving, the education subject and grading types is missing

### [3.112.0] - 2024-12-20
- Implemented: Develop changes to the Jordan CSPD API
- Bug Fixed: Institutions > Students/Staff > Add: Internal search is taking too long
- Bug Fixed: Institutions > Performances > Report Cards > Download All : This process causes multiple sleep processes on the database
- Bug Fixed: Directory > Student / Staff > General > Identities: when viewing or editing UNHCR identities under Directory page, the page give 404 error
- Bug Fixed: Institutions > Staff: The count of staff in Institutions > Staff page is incorrect

### [3.111.3] - 2024-12-12
- Bug Fixed: Institutions > Students > Add > External Search: External Search does not return list of students even when external data source is configured
- Bug Fixed: Institutions > Students > Add: Display an error message if the UNHCR number is not found in the external data source.
- Bug Fixed: Institutions > Performance > Report Cards: Unable to generate report cards even though system date is within generate end date
- Bug Fixed: Infrastructure > Overview: If user key in the same size as building when adding floor, they are not able to proceed
- Bug Fixed: Institutions > Students: When doing transfer for enrolled (repeater) student, the status enrolled (repeater) does not follow to the next institution

### [3.111.2] - 2024-11-21
- Bug Fixed: Administrations > Performances > GPA/ Cumulative GPA : Issues when viewing GPA/Cumulative GPA
- Bug Fixed: Institutions > Students > Academic > GPA: Duplicate Christmas terms
- Bug Fixed: Institutions > Performance > Assessments: Updates to Exemptions

### [3.111.1] - 2024-11-12
- Bug Fixed: Institutions > Performance > Assessments: When marks are not entered, it should considered as 0
- Bug Fixed: Develop a field, configuration and placeholder for Cumulative GPA Part 2

### [3.111.0] - 2024-10-25
- Implemented: Develop a field, configuration and placeholder for Cumulative GPA
- Implemented: Develop a function to flag specific students as exempt from specific assessments items - part 2 (reports)
- Bug Fixed: Institutions > Staff > Transfer: When user initiate a transfer, the staff did not show on the new institution even after transfer is successful
- Bug Fixed: Institutions > Performances > Assessments: Total marks are not showing correctly
- Bug Fixed: Institutions > Academic > Schedules > Timetables: when accessing timetable module, the page navigate to the home page even when permission is given
- Bug Fixed: Institutions > Students/Staff > Identities: Develop a preferred identity type

### [3.110.0] - 2024-10-17
- Implemented: Develop changes to the Add Student Wizard for Refugee Identity Type
- Bug Fixed: Institutions > Students > Export: There is no email data (email column) showing in the export file
- Bug Fixed: Institutions > Infrastructure > Overview > Edit: User should be able to edit start date
- Bug Fixed: Directory > General > Identities: It redirects to the wrong student when trying to edit identities
- Bug Fixed: Update Google Analytics Code in OpenEMIS core
- Bug Fixed: Administration > APIs > Credentials: when using a super role user to create API credentials, the page gives a message that "You are not authorized to access this page"

### [3.109.0] - 2024-09-26
- Implemented: Develop a function to flag specific students as exempt from specific assessments items

### [3.108.0] - 2024-09-26
- Implemented: Develop an OpenEMIS Core Download Student Report Cards v4 API
- Bug Fixed: Institutions > Staff > Career > Appraisals: Increase character length
- Bug Fixed: Institutions > Students/Staff > Add: Confirmation should validate credentials for v3
- Bug Fixed: Institutions > Students > Pending Transfer Out > Bulk Student Transfer Out: When doing bulk transfer student, the page gives a 404 error 
- Bug Fixed: Institutions > General > Overview > Edit: Allow user to turn on and turn off this validation on address
- Bug Fixed: Institutions > Students > Promote: Getting 404 error when promoting students in this school
- Bug Fixed: Institutions > Meals > Students > Export: When exporting student meals, the page gives a 404 error

### [3.107.9] - 2024-09-18
- Bug Fixed: Login Page: The screen did not change to OTP when 2FA login authentication is enabled
- Bug Fixed: Institutions > Meals > Students: When only given permission to only view student meals, the export button is showing
- Bug Fixed: Institutions > General > Overview > Edit: When editing institution overview information, the system shows an error message but not indicating where is the error
- Bug Fixed: Institutions > Students > Export: When exporting students report, the name of students is only showing first and last name
- Bug Fixed: Directory  > Professional > Qualification: When editing staff qualification under Directory module, the page gives an error without indicating what is the error
- Bug Fixed: Login Page : Optimize query upon login
- Bug Fixed: Administration > System Setup > Education Structure: When security roles users are given permission to view, edit, add and delete education structure functions, they are still getting 404 error
- Bug Fixed: Institutions > Staff: User can delete position that is still active though it cannot be deleted Part Two
- Bug Fixed: Institutions > Performances > Report Cards : System should retain the GPA and the Report card in the new Class

### [3.107.8] - 2024-08-29
- Implemented: Develop changes to add Education Subject column to the existing Institution Subjects report
- Bug Fixed: Institutions > Report Cards > Comment: When viewing/editing report cards comment, students are not appearing
- Bug Fixed: Institutions > Students > Undo > Graduated: When undoing graduation, the system gives an error message
- Bug Fixed: API: Need full file name with the URL to let us download the file

### [3.107.7] - 2024-08-19
- Implemented: Develop a default Laravel page for OpenEMIS Core
- Bug Fixed: Administration > Security > Roles: Confirmed that user do not have edit permission for both roles
- Bug Fixed: Implement API Security by Role Part Two
- Bug Fixed: Institutions > Staff > Edit: Change in Staff Type: There is 404 error when approving staff start date
- Bug Fixed: Institutions > Performance > Assessments > Reports: Assessment Report generation did take awhile however, report did got generated

### [3.107.6] - 2024-08-13
- Bug Fixed: Administration > Data Management > Copy: Performance Competencies: When using the copying feature to copy Competency, the Competency Period is not copied over
- Bug Fixed: API Changes from Jordan
- Bug Fixed: Administration > Communication > Alerts: Adds "Never" to stop notifications
- Bug Fixed: API- Changes to users API

### [3.107.5] - 2024-07-25
- Bug Fixed: Administration > Training > Session > Evaluators: Evaluators not appearing when added
- Bug Fixed: Institutions > Academic > Subjects: When assigning student to a subject, the system shows a successful message but upon editing back, the student is showing as unassigned
- Bug Fixed: Institutions > Performances > Report Cards: When there is a huge query running on institution student report cards table, and user tries to generate a report card, system will redirect back to Report Cards list page with a yellow notice message
- Bug Fixed: API: Jordan changes

### [3.107.4] - 2024-07-22
- Bug Fixed: Administration > Data Management > Copy: When user use the copy function to copy features, the record does not get copied over

### [3.107.3] - 2024-07-04
- Bug Fixed: API : Institution Positions endpoint are missing required data
- Bug Fixed: API: APIs are not working properly

### [3.107.2] - 2024-06-25
- Bug Fixed: Institutions > Attendance > Students: No scheduled class button is taking very long to load and the query takes a long time to run.

### [3.107.1] - 2024-06-14
- Bug Fixed: OpenEMIS Core Training v4 APIs is not working due to changes in table structure
- Bug Fixed: Institutions > Infrastructure > Overview > Floor > Add: When adding buildings, they face a 404 error.
- Bug Fixed: Institutions > Performance > Report Cards: The GPA for Student 1602270826 is not showing despite regenerating
- Bug Fixed: API: When retrieving the institution schedule timetable using API v4, it gives a 404 error status
- Bug Fixed: Institutions > Performance > Report Cards > Merge and Download PDF: When merging and downloading PDF for students report card, the page gives a 404 error.

### [3.107.0] - 2024-05-20
- Implemented: Develop changes to OpenEMIS Core Training feature
- Implemented: Develop a migration script to remove edit account permission
- Implemented: Remove OpenEMIS Core swagger v2 API YAML file
- Bug Fixed: Institutions > Staff: User can delete position that is still active
- Bug Fixed: Institutions > Search: when searching for schools that have " Ê» " OR " ' ", the search returned schools with the " Ê» " and " ' "even if search string contained " ' "
- Bug Fixed: Institutions > Finance > Institution Fees: Fees that show 0 should not show
- Bug Fixed: Institutions > Finances > Student Fees: The page is not showing the fees configured in Institution Fees page
- Bug Fixed: Sign in with Microsoft login
- Bug Fixed: Registration: Identity number API is not able to filter properly
- Bug Fixed: Institutions > Attendance > Students: When i marked unexcused absent for a class, the system gives an error
- Bug Fixed: API: Report card Angular pages
- Bug Fixed: Institutions > Classes > Unit / Course : Labels are not reflected

### [3.106.0] - 2024-05-10
- Implemented: Develop OpenEMIS Core Training v4 APIs
- Implemented: Develop changes to OpenEMIS Core Staff v4 API
- Bug Fixed: Institutions > Infrastructure > Overview > Buildings > Add: When adding buildings, they face a 404 error.
- Bug Fixed: Institutions > Performance > Report Cards: Error generating Report Card for Student 117372
- Bug Fixed: Reports > Institutions: Report should not show any error
- Bug Fixed: Administration > Performance > Outcomes: When user delete Outcomes Templates, user is able to delete the templates together with the associated records.
- Bug Fixed: Institutions > Academic > Schedules > Intervals > Edit: User is not able to edit the interval
- Bug Fixed: API: API does not exist as in current core feature in report card comment when user edit user can see dropdown & for that dropdown value for comment code
- Bug Fixed: Institutions > Staff > Edit > Change in FTE: User's end date is not updated according to the value you add in the interface
- Bug Fixed: Administration > Performance > Assessments > Assessments Periods > Edit: The field period weight is editable

### [3.105.0] - 2024-05-02
- Implemented: Develop changes to OpenEMIS Core Institution v4 API
- Implemented: Develop OpenEMIS Core Themes v4 APIs
- Bug Fixed: Reports > Custom > Final Emis ØªÙ‚Ø±ÙŠØ± Ø§Ù„ÙØ§ÙŠÙ†Ù„ Ø§ÙŠÙ…Ø³ : Error Message is showing for Final EMIS Report
- Bug Fixed: Create migration to update primary keys to prevent duplicates
- Bug Fixed: Institutions > Staff > Add: If there is no configuration under Add New Staff, the system should allow user to add the staff
- Bug Fixed: Report > Survey: Duplicate institutions in the survey report
- Bug Fixed: Directory > Students > General > Identities: When adding Identity in Directory page, the page gives 404 error
- Bug Fixed: Reports > Examinations: Unable to filter for examination centres
- Bug Fixed: Report > Training: Employee Training Card is not able to filter for any candidates
- Bug Fixed: Institutions > Staff > Edit > Change in FTE: The system shows 404 error when changing the FTE for staff

### [3.104.0] - 2024-04-26
- Implemented: Develop individual student and staff completeness feature
- Implemented: Develop Examinations results feature v4 APIs
- Bug Fixed: Reports > Students> Student Health Report: When generating Student Health Report and only selected area is selected, the report generated is showing all area
- Bug Fixed: Institutions > Survey > Forms: When saving answer for one form(repeater question), it is saved across for other forms
- Bug Fixed: Institutions > Survey > Forms: Survey gives 404 error when trying to save a survey with the question with Checkbox type
- Bug Fixed: Institutions > Academic > Curriculars: Name change to Co-Curricular in the DB instead of Curricular
- Bug Fixed: Registrations: Custom fields are not working

### [3.103.0] - 2024-04-22
- Implemented: Develop placeholders for Institution Profile template
- Implemented: Develop additional advanced search filters
- Bug Fixed: Institutions > Academic > Institution Curricular: System allows user to select students that are enrolled in previous academic period
- Bug Fixed: Institutions > Students > Custom Fields: Student with dropdown is not able to be saved
- Bug Fixed: Registrations: User is not able to complete registrations

### [3.102.0] - 2024-04-16
- Implemented: Develop an option to allow multiple external data source: identity including "Jordan UNHCR database"
- Bug Fixed: Institutions > Finance > Student Fees > Add/View: The ordering of the Student fees is not in order for adding or viewing
- Bug Fixed: Swagger: Update documentation for API/v4/system-configurations/{configID
- Bug Fixed: Institutions > Students > Add: When adding students, user can save and student is added successfully without entering mandatory custom fields
- Bug Fixed: Report queries table- The following queries should be executed without any error
- Bug Fixed: Institutions > Students > Promote: Dropdown is showing wrongly
- Bug Fixed: Institutions > Academic > Institutions Curriculars > View > Students tab: Users are not able to add students under Institution Curriculars even though permission is given
- Bug Fixed: API: Attendance Type API is not working
- Bug Fixed: Update Swagger for Academic Period
- Bug Fixed: Institutions > Survey > Forms: Cannot save survey when adding a number field as "unique"
- Bug Fixed: Registration: Education grade API should be filtered by Institution
- Bug Fixed: Add parameters to Student Meal API v4

### [3.101.0] - 2024-04-07
- Implemented: Develop function to search by OpenEMIS ID when adding students, staff and guardians in Directory and Institution module
- Implemented: Remove unused System Configurations
- Implemented: Develop Data Validation Report
- Bug Fixed: Develop API Directory add staff/student/guardians feature Part 5
- Bug Fixed: API: Message should show successful
- Bug Fixed: Registration: Education grade should be filtered by Institution
- Bug Fixed: Administration > Profiles > Institutions: Staff profile is stuck in progress
- Bug Fixed: Institutions > Survey > Forms: Text field type with URL validation does not work on repeater form question

### [3.100.0] - 2024-04-01
- Implemented: Develop system validations
- Implemented: Develop add student/staff/guardian functions v4 APIs (Part III)
- Bug Fixed: Institutions > Staff > Add: When the user configures the mandatory field for either or all of the following fields, it is not showing as mandatory in the add page
- Bug Fixed: Update Swagger for API: Post Security Users is showing get response
- Bug Fixed: Institutions > Students > Add: Able to transfer students when capacity is full
- Bug Fixed: Administration > Examinations > Results > Import: When downloading the importing template for Examinations results, the page just loads and not showing any error or not downloading the template
- Bug Fixed: Registration: When inputting email to register students in OpenEMIS Registrations, the email does not show in OpenEMIS Core
- Bug Fixed: Develop API Directory add staff/student/guardians feature Part 2
- Bug Fixed: Institutions > Academic > Classes : Classes is not sorted in ascending order
- Bug Fixed: Institutions > Report Cards > Comments: Class subject staff not able to insert comments
- Bug Fixed: Institutions > Performance > Report Cards: Report card hitting error status

### [3.99.1] - 2024-03-15
- Implemented: Update Swagger for institution student and institution student absence v4 APIs
- Implemented: Develop OpenEMIS Core Meals v4 APIs
- Bug Fixed: Administration > Security > Groups: When users are not found upon adding users to the user group page, the error message says "No Guardian found
- Bug Fixed: Institutions > Performance > Report Cards: Principal placeholder is showing wrongly when same position number is used for same staff
- Bug Fixed: Administration > System Configuration > Webhook: First name is showing weirdly
- Bug Fixed: Administrations > Education Structures > Setup > Subjects : System should restrict delete if there are existing child records.
- Bug Fixed: Administration > Updates: Upgrade should show update
- Bug Fixed: Institutions > Overview: User is unable to upload image though dimension is below 200 * 200
- Bug Fixed: Institutions > General > Shifts: When deleting Institution Shifts, system gives 404 error
- Bug Fixed: Institutions > Dashboard/Academic > Programmes : Education Programmes & Grades is not sorted in ascending order
- Bug Fixed: Institutions > Dashboards > Staff Attendance: As long as a staff has a Time In record, he should be marked as present.
- Bug Fixed: Reports > Institutions > Students: Remove the age column
- Bug Fixed: Develop add student/staff/guardian functions v4 APIs (Part IV)
- Bug Fixed: Institutions > Staff: User is not seeing institutions position specifically positions that used to be assigned to them when assigning staff to institutions

### [3.99.0] - 2024-03-05
- Implemented: Develop new Last Login Report
- Implemented: Develop changes to the Logins Report
- Implemented: Develop add student/staff/guardian functions v4 APIs (Part II)
- Bug Fixed: Directory > Add > Guardian: When adding new guardian, it should not depend on the session on directory page
- Bug Fixed: Institutions > Students/Staff > Add: Contact information is missing
- Bug Fixed: API: Attendance API is not working properly
- Bug Fixed: API: Student Attendance Mark Type API has the wrong name

### [3.98.15] - 2024-02-23
- Bug Fixed: Directory > Add > Guardian: Adding as guardian still overwrites their password
- Bug Fixed: Institution/Directory > Students > Guardian > Add: Contacts does not appear in the Contacts page when adding guardian via Student
- Bug Fixed: Administrations > System Setup > Labels : Curriculars is not added to Label feature
- Bug Fixed: Administration > Survey > Forms > Status Tab: When deleting a status, the institution list in recipient tab is not deleted and the survey is still showing under Institution level
- Bug Fixed: Institutions > Attendances > Staff : Calculation for late in the Mini Dashboard should show based on the Staff time-in record.
- Bug Fixed: Institutions > Academic > Programmes: Subjects are showing even when not selected upon adding programme in Institutions page
- Bug Fixed: Directory: Photo is not showing
- Bug Fixed: Develop Staff Attendance feature v4 APIs

### [3.98.14] - 2024-02-16
- Implemented: Update Swagger document for Meals feature v4 APIs
- Bug Fixed: Institutions > Academic > Classes: Disabling unit and courses to not be showing on the classes page, the page is still showing unit and courses
- Bug Fixed: Administration > Examinations > Results: Students are not appearing under Results page. The message displayed seems to be incorrect as weight is already configured
- Bug Fixed: Institutions > Students: Promotion/Repeating/Graduation no translation
- Bug Fixed: Institutions > Students/Staff: Photo is not showing
- Bug Fixed: Develop Swagger for Student Attendance feature v4 APIs

### [3.98.13] - 2024-02-09
- Implemented: Develop Institutions Classes feature v4 APIs
- Implemented: Develop Student Attendance feature v4 APIs
- Implemented: Develop system configurations v4 APIs
- Bug Fixed: Administrations > Security > Roles: There is no permission to allow users to access the Manual tab in Administration page
- Bug Fixed: Institutions > Staff > End Of Assignment: User have 2 positions user wants to end the first position but not able to
- Bug Fixed: Institutions > Staff > Add: When adding staff, the Position Grade is not showing correctly for Staff Position Titles as configured in Field Option
- Bug Fixed: Develop Staff Attendance feature v4 APIs Part 2
- Bug Fixed: Institutions > Survey > Forms: Staff list and student list is not working for Annual Statistical Questionnaire Nursery 2023-2024

### [3.98.12] - 2024-02-02
- Bug Fixed: Institutions > Performance > Report Cards: Absence - Excused, Unexcused and Lates cells in the student report card default template is not showing any data
- Bug Fixed: Administration > Data Management: User is not seeing any data management tab even though permission is given
- Bug Fixed: API: Student Meal API v4
- Bug Fixed: API: Some users cannot access login API even though user has permissions
- Bug Fixed: Administration > Survey > Forms > Recipients: If institution is removed from recipients, API should validate and user should not able to add that institution
- Bug Fixed: Update Institution Infrastructure Summary Report
- Bug Fixed: Institutions > Students: The dropdown for Institution Grades is not showing even though there are Institution Programmes
- Bug Fixed: Institutions > Students > Add: The file UI is too big
- Bug Fixed: Institution > Students: Promoting/Graduating button should show Promoting/Repeating/Graduating

### [3.98.11] - 2024-01-26
- Implemented: Develop Staff Attendance feature v4 APIs
- Bug Fixed: Update Swagger for OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 4 
- Bug Fixed: Institutions > Student > Add: Upon adding, the student is not in the pending admission page - this applies when system configuration "Add New Student > "Default Student Admission Status" is set to "Open"
- Bug Fixed: Institutions > Students > Add: When adding the file custom field for student, the custom field does not appear on the add student page
- Bug Fixed: Institutions > Performance > Report Cards: Principal placeholder is showing wrongly
- Bug Fixed: API: It should return "message": "Invalid Parameters", "data": [], error or success}

### [3.98.10] - 2024-01-19
- Bug Fixed: Institutions > Survey > Forms: When saving, user is getting an error selecting assignee
- Bug Fixed: API: API Security for all APIs Part two
- Bug Fixed: Institutions > Performance > Assessments > Report: Marks are not showing in the assessment report even though is it showing on the assessment page
- Bug Fixed: Institutions > Messaging > Recipient Level: Students that have no class assigned does not receive the message
- Bug Fixed: Reports > Institution > Infrastructure: When generating report for Infrastructure room, the report is empty
- Bug Fixed: Institutions > Students > Academic > Curriculars: 404 error showing
- Bug Fixed: Attendance > Students: Repeated students should be showing based on start date and end date
- Bug Fixed: Swagger: Update the swagger documentation to https://uat-emis.moe.gov.jo/openemis-core-uat/api/v4/institution-types/list
- Bug Fixed: Administration > Profiles > Institutions > Generate: Stuck in progress
- Bug Fixed: User that is not super admin is unable to create survey

### [3.98.9] - 2024-01-12
- Implemented: Develop updates to nationalities v4 APIs
- Implemented: Develop README.md file
- Bug Fixed: Attendance > Students: Enrolled students should be showing based on start date and end date
- Bug Fixed: Reports > Survey Reports: Report is showing error
- Bug Fixed: Develop Swagger Report Card Comments feature v4 APIs
- Bug Fixed: API: Student Transfer in is not working properly
- Bug Fixed: Institutions > Academic > Programmes List page: Page is sorted based on the Date and Time when the Grade is configured for the Institution followed by the Alphabetical order of the Grade.
- Bug Fixed: Institutions > Infrastructure > Assets > Import: When users are granted permission to execute assets, they are not seeing the import button
- Bug Fixed: Infrastructures > Overview > Rooms > Add Page: Effective Date is not mandatory
- Bug Fixed: Institutions > Performance > Assessments > Report: The word "Average" in assessment report is not translated
- Bug Fixed: API: Get All Staff for All Institution Status shows 500 internal server error and data is not showing in the response (able to replicate in demo too)

### [3.98.8] - 2024-01-04
- Implemented: Develop Institution Timetables feature v4 APIs
- Bug Fixed: Institutions > Attendance > Students > Import: When importing absences, the system does not update
- Bug Fixed: Administration > Performance > Assessment > Grading Types: Unable to delete grading types that are newly created
- Bug Fixed: Institutions > Infrastructure > Asset: User is not able to see import button
- Bug Fixed: API: Assessment grading option ID needs to be mandatory
- Bug Fixed: Date of death validation is showing even when the date of death is disabled

### [3.98.7] - 2023-12-28
- Implemented: Develop Institution Infrastructure Summary Report
- Bug Fixed: Institutions: The search bar sometimes disappear then reappear back
- Bug Fixed: Institutions > Dashboard: The data on the dashboard page does not match the data on the students page
- Bug Fixed: Directory: An error message of "Identity Number cant be empty if Identity Type is specified" when Identity Type is not even selected
- Bug Fixed: API: Update Workbench APIs to include the link of the workflow step
- Bug Fixed: Administration > Profile > Institution: Update to placeholder for count of promoted students last year
- Bug Fixed: Administration > Training > Sessions > Applications > Add: The fields for Staff, Training Session and Institution is a number field type
- Bug Fixed: Report: When clicking on the "Report breadcrumbs", the page gives 404 error

### [3.98.6] - 2023-12-22
- Implemented: Develop Report Card Comments feature v4 APIs
- Implemented: Develop date of death field
- Bug Fixed: Reports > Institutions > Student Attendance Summary: When generating the Student Attendance Summary report, the data provided is not correct. For example, the date present and date absent are not showing
- Bug Fixed: Update swagger delete student attendance
- Bug Fixed: Administration > Performance > Report Cards - Processes: When using the filters in processes page, the system clears other filters too
- Bug Fixed: Institutions > Performance > Report Cards: When permission is not given for users to generate report card, the user is still able to see the generate button
- Bug Fixed: Update Swagger for API: Swagger is showing wrong response
- Bug Fixed: Institutions > Performance > Infrastructure > Overview: Remove the start date validation when changing the room type
- Bug Fixed: Institutions > Report Card > Comments: Homeroom Teacher and Teacher should be able to see the subject tabs
- Bug Fixed: API: API is not returning any result
- Bug Fixed: Staff > Career > Leave (for sick leave): The assignee list does not show all list of assignee listed in the all workflow when applying leave for staff
- Bug Fixed: Institutions > Messaging: The ordering is following the Institution ordering
- Bug Fixed: Institutions > Attendance > Students: User 1629618893 who is assigned to Institution ID 112696 and its a homeroom teacher for nine grade class dr is not able to see the students in the class
- Bug Fixed: Administrations > Training > Results > Edit > Save: When saving training results for trainee, it gives 404 error
- Bug Fixed: Staff > Career > Attendances: The record did not get deleted even when successful message display
- Bug Fixed: Institutions > Attendance > Staff: Rollback the changes for When clicking on "View History Log", the page navigates to the wrong page

### [3.98.5] - 2023-12-15
- Bug Fixed: Institutions > Performance > Report Cards: Report card GPA is showing 0 for transferred students

### [3.98.4] - 2023-12-14
- Implemented: Develop a refugee column on the nationalities page and allow selection of an external data source: identity
- Bug Fixed: Institutions > Students > Add > Date custom field: It is not displaying correctly
- Bug Fixed: Institutions > Students > Add: Not all words that are added for translation is reflected on the interface when using other language
- Bug Fixed: Reports > Students: Student Health Report: Report is stuck in progress
- Bug Fixed: API: Assessment item results API should check for action type
- Bug Fixed: OpenEMIS Registration: The system prompts to enter number custom field even though it is not mandatory
- Bug Fixed: Institutions > Academic > Houses: When adding students, the list should filter based on the academic period and shows only enrolled status students
- Bug Fixed: Institutions > Survey > Forms > Repeater Question: There is an issue with the alignment of words in the survey checkbox type
- Bug Fixed: Administration > Performance > Assessment > Grading Types: System allow deletion of grading type even though there is associated records
- Bug Fixed: Institutions > Students > Withdraw: System should allow withdrawal for institution students student status ID = 1

### [3.98.3] - 2023-12-08
- Bug Fixed: Institution > Staff: Staff name is showing more than once in the staff page
- Bug Fixed: Personal > Scholarships: The student does not have the ability to apply for the scholarship when logging into their account
- Bug Fixed: Getting multiple records not found
- Bug Fixed: Directory > Users page / Institutions > Staff /Student page : Changes to Add from External Source
- Bug Fixed: Administrations > Security > Roles:Delete button for demographics is disabled
- Bug Fixed: Institutions > Academic > Houses > Export: When exporting houses report, the system keep giving internet connection issue
- Bug Fixed: Administrations > Data Management > Archive : Changes to List page
- Bug Fixed: Update Swagger for Develop Assessments feature v4 APIs
- Bug Fixed: Institutions > Dashboard: "Number of Students by Stages" in Institutions > Dashboard be updated to say "Number of Students by Grade"
- Bug Fixed: Institutions > Performance > Outcomes: Import template includes other education grades even when filter is selecting Primary 1
- Bug Fixed: Institutions > Academic > Houses: Other academic period are not showing
- Bug Fixed: API: The response is not returning the expected result
- Bug Fixed: Administration > Performance > Assessments: When adding assessment items to the assessment, the system gives a successful message but does not show the assessment items

### [3.98.2] - 2023-12-01
- Implemented: Implement API Security by Role
- Implemented: Develop changes to Scholarship Application Report
- Implemented: Develop add student refugee system configuration
- Bug Fixed: Develop Swagger for add student/staff/guardian functions v4 APIs
- Bug Fixed: API: The API used to mark Absence does not check if the student is assigned to the class, grade, school, and academic period for which attendance/absence is marked
- Bug Fixed: Institutions > Survey > Forms: Number Field Type: User is not able to type more than 10 digits when there is no validation
- Bug Fixed: Institutions > Performance > Competency: When selecting an education grade competency from a multi-grade class, other students from other education grade is also shown on the list
- Bug Fixed: Institutions > Staff: Export: When exporting the staff list, the data is not updated
- Bug Fixed: Administration > Performance > Assessments > Edit Assessments Periods: Field is hardcoded
- Bug Fixed: Institutions > Performance>Outcomes: Import function for outcomes should be the same for assessments
- Bug Fixed: Institutions > Staff > Career > Attendance: Attendance tab is not loading

### [3.98.1] - 2023-11-29
- Implemented: Move Competencies and Outcome Reports from Reports > Custom to Reports > Students
- Implemented: Develop messaging feature
- Implemented: Develop a feature to merge user accounts
- Implemented: Develop a system configuration item for default meals delivery status
- Implemented: Develop Assessments feature v4 APIs
- Bug Fixed: Institutions > Students/Staff > Add page : System auto generate the password even if the user already has their own password
- Bug Fixed: Administration > Data Management > Archive: Student Assessment Archive records are not showing correctly
- Bug Fixed: Institutions > Meals > Students: User is not able to save meal records
- Bug Fixed: Institutions > Performance > Report Cards: When permission is not given for users to generate report card, the user is still able to see the generate button
- Bug Fixed: Administration > Data Management > Copy: The naming for copying report cards is "Report Cards"
- Bug Fixed: Institutions > Attendance > Students > Export: Report is not showing correctly
- Bug Fixed: Administration > Training > Courses: The page navigate to 404 error when saving the training course
- Bug Fixed: Institutions > Attendance > Staff: There is an issue in viewing and seeing available buttons in taking attendance using Tablets.
- Bug Fixed: Administration > Scholarship > Applications: When attachment types is mandatory when applying scholarship, the system still allow user to apply the scholarship without the system checking if the mandatory attachment is added
- Bug Fixed: Institutions > Attendance > Staff: When clicking on "View History Log", the page navigates to the wrong page
- Bug Fixed: Institutions > Survey > Forms: There is an issue with the alignment of words in the survey checkbox type.
- Bug Fixed: Administration > Performance > Report Cards: Processes page: Add academic period filter
- Bug Fixed: Institutions > Students > Academic > Competencies: Competencies are not showing even when Performance > Competencies for student is updated

### [3.98.0] - 2023-11-21
- Implemented: Develop a configuration for Default Student Admission Status
- Implemented: Develop Workbench feature v4 APIs
- Implemented: Develop File Storage v4 API
- Implemented: Institutions > Performance > Assessments > Assessment Report: Data not showing for Total Absence of Days Placeholder
- Implemented: Develop a migration script to update procedures, events, and triggers for the real time attendance dashboards
- Bug Fixed: Administration > System Setup > System Configuration: Authentication User is unable to switch back to Core using SSO
- Bug Fixed: Reports > Data Quality: When generating the Age Outliers report, the report is stuck in progress
- Bug Fixed: API: Competencies API working
- Bug Fixed: API: Post Security Users is showing get response
- Bug Fixed: API: Get all academic period is not working
- Bug Fixed: Institutions > General > Overview: The system allows uploading of image more than what it is advised
- Bug Fixed: Administration > System Setup > Field Options: When user is given permission to access field option, the page navigates to homepage under user account
- Bug Fixed: Report > Students/Staff: When downloading student and staff photo, the page gives an error message that says file does not exist
- Bug Fixed: Registration: Age validation is not working

### [3.97.3] - 2023-11-09
- Implemented: Develop a function to copy Institution > Performance > Outcomes from one academic period to another
- Bug Fixed: Institutions > General > Profiles > Students: Data is not showing with customised template
- Bug Fixed: Institutions > Positions > Import: Able to insert invalid shift option in the template
- Bug Fixed: Institutions > Staff > Transfer: When staff is transferred with is_homeroom = yes, homeroom teacher role should be added
- Bug Fixed: Institutions > Performance > Report Cards: GPA should be reflected based on assessment item results
- Bug Fixed: Report > Institution > Asset: Parent filtering by region and country is not working
- Bug Fixed: Institutions > Students > Add (Student Transfer): The end date is incorrect and does not follow the academic end date
- Bug Fixed: Institutions > Survey > Forms: The date field for repeater form alignment seems to be out
- Bug Fixed: API: Swagger is not updated for assessment item results
- Bug Fixed: OpenEMIS Registrations: System is not showing the updated values configured in Field options
- Bug Fixed: OpenEMIS Registrations: Dropdown will show Avory Primary School-P1002
- Bug Fixed: Institutions > Academic > Classes: User is unable to save classes
- Bug Fixed: Registration: Institutions is not listed in alphabetical order for ease of selection.
- Bug Fixed: Institutions > Attendance > Staff: The "ðŸš«" is showing when hovering over the timebox in Institutions > Attendance > Staff.
- Bug Fixed: Report > Institutions > Students: Add the Ownership field to Report
- Bug Fixed: Survey App: User should be redirected to survey app instead of OpenEMIS core
- Bug Fixed: Administration > Performance > Assessment: Default template is not working

### [3.97.2] - 2023-10-30
- Implemented: Develop Sex and Date of Birth fields for the Student List survey form
- Implemented: Develop a function to copy student report cards in Data Management > Copy feature
- Bug Fixed: OpenEMIS Core(Security): Security Fixes Part 3 add
- Bug Fixed: Administration > Data Management > Copy: Getting 404 error
- Bug Fixed: Institution > General > Overview > Profile > Classes: When viewing or downloading PDF for classes profile, the page navigates to 504 gateway error/404 error
- Bug Fixed: Institutions > Students > Transfer: User is trying to transfer student but it is unable to because of behaviours
- Bug Fixed: Institutions > Dashboard: When disabling Infrastructure Overview for Institution Completeness, the Infrastructure Overview is still showing
- Bug Fixed: Directory > Student > Academic > Subjects: Marks are not showing
- Bug Fixed: User profile > Institutions > Performance > Assessments: When clicking on the report button, the page navigates to the home page
- Bug Fixed: User profile > Institutions > Performance > Assessments: When clicking on the export button, the report shows student's name more than once.
- Bug Fixed: Students > Export: The total number of students in the export report does not tally the same total of students against the interface
- Bug Fixed: Institutions > Attendance > Students: The number of students in the attendance page does not tally the number of students in the classes page
- Bug Fixed: Institutions > Performance > Assessments > Report > User is getting 404 when generating report

### [3.97.1] - 2023-10-23
- Implemented: Develop new â€œDescriptionâ€ field for Staff Positions
- Implemented: Include README and CONTRIBUTING files in the repository for GitHub
- Bug Fixed: Develop changes to asset feature part two
- Bug Fixed: Administration > Security > Users: The field modified by and created by is showing the security users ID
- Bug Fixed: Administration > Security > Group: When removing the area selected, the system does not removed it
- Bug Fixed: Administration > Security > Groups: When an institution is DELETED, the system auto-creates a new user group linked to the institution deleted
- Bug Fixed: Institutions > Attendance > Staff: The timebox does not go away when user clicking away
- Bug Fixed: Administration > Data Management > Copy: Change the system logic to only copy assessment templates/periods that have data last academic period
- Bug Fixed: OpenEMIS Registrations: Mandatory Custom Fields in OpenEMIS Core is not showing as mandatory in OpenEMIS Registrations
- Bug Fixed: Report > Students > Student Health Report: The data is empty when the area level or area name field is filtered where is not selecting
- Bug Fixed: Institutions > Student > Guardian > Add/Institutions > Students > Add: There is no permission for user to add guardian of students
- Bug Fixed: Report > Institution > Cases: Filters for area education do not take consideration for parent ID
- Bug Fixed: Institutions > Survey > Forms: When saving, date field is populated for other students even when not entered
- Bug Fixed: Institutions > Academic > Curriculars: The total number of students did not get updated
- Bug Fixed: Administration > System Setup > Custom Fields>Students: When updating fields, it is not updated correctly in student custom forms fields
- Bug Fixed: Survey API: The API response should only return active surveys
- Bug Fixed: Registration: Implement validation for the Date of Birth field to ensure users enter the date in the correct format

### [3.97.0] - 2023-10-12
- Implemented: Develop staff list survey question type
- Implemented: Develop staff list survey v2 (CakePHP) API
- Bug Fixed: Institutions > Students > General > Guardian: When adding guardians, the relation type ordering does not match according to the order that was configured in guardian relations in field options
- Bug Fixed: Institutions > Academic > Classes: Staff is set "Yes" to homeroom teacher but not showing in the list of either homeroom teacher or secondary teacher
- Bug Fixed: Report > Institution > Cases: Filters for area education do not take consideration for parent id
- Bug Fixed: Institutions > Academic > Classes: When disabling the fields for unit and course for Institutions, the page still shows the fields for unit and course
- Bug Fixed: Institution > Statistics > Standard: The report is stuck in progress
- Bug Fixed: Institutions > Performance > Report Cards: When generating student report cards for past academic periods, GPA is not showing
- Bug Fixed: Institutions > Academic > Subjects: When adding more subjects under Institutions Programmes, the subjects is not showing for other classes except for first class
- Bug Fixed: Administration > System Setup > Field Options > Staff Position Titles: Page gives 404 error
- Bug Fixed: Institutions > General > Shifts: System allows user to add Same Shift more than once.
- Bug Fixed: Administration > Performance > Report Cards: User should be able to edit the name of the report card
- Bug Fixed: Institutions > Staff > Transfer: When staff is transferred, the staff position in the previous institution is still linked to the staff

### [3.96.1] - 2023-10-06
- Bug Fixed: OpenEMIS Registration: When institutions are inactive in OpenEMIS Core, the institutions still show in the dropdown list in OpenEMIS Registrations
- Bug Fixed: Administration > Workflows: Users given permission for workflows not seeing assignee
- Bug Fixed: Report > Student > Contacts : Report is taking too long for user

### [3.96.0] - 2023-10-05
- Implemented: Develop OpenEMIS Core v4 APIs for the examination features
- Bug Fixed: Administration Dear Dr Elizabeth,

As discussed during our call today, we are sharing example exam reports to get your feedback on the equivalent OpenEMIS Exams reports to see if we should create any new reports or update existing reports.

Thank you > Data Management > Archive: Data is showing 0 but user is able to see archive when clicking archive button
- Bug Fixed: Institutions > Infrastructures > Overview: Change warning message
- Bug Fixed: Institution > Statistics > Standard: The report is stuck in progress
- Bug Fixed: Institutions > Contacts > People: The preferred field is showing as number text
- Bug Fixed: Administration > System Setup > API > Securities: Page should be removed
- Bug Fixed: Administration > System Setup > Field Options > Curricular Types: Change Curriculars to Co-curricular
- Bug Fixed: Directory > Delete users: Not able to delete user (staff specifically) as the associated records "Institutions Staff Shifts" are showing even though the user is no longer assigned to an institution
- Bug Fixed: Reports > Staff > Staff Subjects: The report is stuck in progress when generating 
- Bug Fixed: Institutions > Performance > Assessments: When an user did not enter marks, it should not show as 0.00
- Bug Fixed: Reports > Institutions > Classes: The data in the report is inconsistent
- Bug Fixed: Reports > Surveys: Institutions - Not Completed are not showing
- Bug Fixed: OpenEMIS Core(Security): Security Fixes Part 4
- Bug Fixed: Institutions > Students > Import: Not able to import students
- Bug Fixed: Institutions > Students > Promote: 404 error when promoting students
- Bug Fixed: Institutions > Staff > Position: When changing from not homeroom teacher staff type to homeroom teacher staff type, there is an error message
- Bug Fixed: Institutions > Students/Staff > Export: Less queries to run to get better results and high system performance
- Bug Fixed: Administration > Data Management > Archive: Data is showing 0 but user is able to see archive when clicking archive button
- Bug Fixed: Institutions > Appointments > Positions: When permission is given to a security role to delete institution positions, users is still unable to delete institution positions

### [3.95.2] - 2023-09-28
- Bug Fixed: OpenEMIS Core(Security): Security Fixes
- Bug Fixed: Institutions > Survey > Forms: The date field for repeater form alignment seems to be out
- Bug Fixed: Institutions > Positions > Import: The error message displaying is empty when importing institutions position fail
- Bug Fixed: OpenEMIS Core(Security): Security Fixes Part 3

### [3.95.1] - 2023-09-26
- Implemented: Create a config item to lock an account after "n" number of failed login attempts
- Implemented: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 2
- Bug Fixed: Institutions > Staff > Import: User is not able to import staff
- Bug Fixed: Administration > System Setup > Academic Periods: When deleting academic period, the page goes to 404 error
- Bug Fixed: Directory > Professional > Licenses: 404 error when approving licenses
- Bug Fixed: Institutions > Infrastructures > Overview: When adding Infrastructure, they face with a 404 error
- Bug Fixed: Institutions > Survey > Forms: User should be able to submit multiple entries for different classes without saving and uploading
- Bug Fixed: Institutions > Attendance: Not able to mark attendance even though calendar have indicated that is half day
- Bug Fixed: Institutions > Students > Export: Student who is repeated from previous academic year is showing as "Enrolled"
- Bug Fixed: Webhook is triggering multiple sleep processes

### [3.95.0] - 2023-09-20
- Implemented: Develop type and priority fields for the cases feature
- Implemented: Develop a function to copy Institution > Performance > Assessments from one academic period to another-Copy of assessment periods
- Implemented: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Adding page, order and limit to get APIs
- Bug Fixed: Staff > Professional > Awards: When adding the staff awards, even when there is successful message, the record is not showing
- Bug Fixed: Students > General > Nationalities: The page gives a 404 error
- Bug Fixed: OpenEMIS Registrations: Other countries is not showing in the drop down list for address area and birthplace area
- Bug Fixed: Registration: Age validation is not working
- Bug Fixed: Institutions > Students > Pending Admission: Add another row for OpenEMIS ID and allow user to click on it
- Bug Fixed: Reports > UIS Statistics: The column "Repeater Students" for all UIS Statistic Report is spell wrongly
- Bug Fixed: Institution: When only given permission to view the Institutions General page (for example), the user is also able to see other modules for which permission is not given
- Bug Fixed: Institutions > Students > Add: Education grade is not showing in this school
- Bug Fixed: Institutions > Performance > Report Cards: Super admin should be able to generate report cards even if it is not within generate start and end date
- Bug Fixed: Administrations > System Setup > Education Structure > Cycle Tab > Admission Age: When adding the students, the system will ensure that the Students Age falls between the range of the education grade admission
- Bug Fixed: Directory > Student > General > Contacts: The system does not allow user to remove email as the following message "There should be at least one Email record"
- Bug Fixed: Personal > Contacts > Edit: When editing contact, they face with a 404 error
- Bug Fixed: Administration > System Setup > Education Structure: When adding the next programme, Education Programmes not seeing other Education System Education Programmes
- Bug Fixed: Institutions > Performance > Assessments: Report is getting gateway error
- Bug Fixed: Report > Institutions > Cases: Existing Filters does not cater to Personal > Cases

### [3.94.4] - 2023-09-15
- Bug Fixed: Administration > Data Management > Archive: Archive is stuck in progress
- Bug Fixed: Institutions > Survey > Forms: The date field for repeater form alignment seems to be out
- Bug Fixed: Institutions > Performance > Report Cards: The generated PDF report card format is not as per the desired format

### [3.94.3] - 2023-09-14
- Bug Fixed: Institutions > Survey > Forms: Survey form that are uploaded in survey app are not reflected correctly in core interface

### [3.94.2] - 2023-09-14
- Implemented: Develop changes to the OpenEMIS Core (CakePHP) v2 upload survey API to include the student list question
- Bug Fixed: Institutions > Students > Import: Not able to import students
- Bug Fixed: Institutions > Students: The institutions showing for the selected area are not showing correctly
- Bug Fixed: Improvements to Tertiary Education feature
- Bug Fixed: Administrations > Workflows > Student Transfer > Receiving/Sending : Remove Option from Post Event
- Bug Fixed: Institutions > Survey > Forms: When a user answers a survey question for Student A, then all other questions for the same student get marked simultaneously
- Bug Fixed: Institutions > Students > Add: Academic Period is showing wrongly when transferred from older academic period to current academic period
- Bug Fixed: OpenEMIS Registration: Assignee for Pending Approval should follow the security role in workflow step
- Bug Fixed: Institutions > Students > Add: When adding the students, the page load very slow/does not load at all

### [3.94.1] - 2023-09-08
- Implemented: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 4
- Bug Fixed: Institutions > Performance > Assessments: Duplicate queries are found
- Bug Fixed: Institutions > Academic > Curriculars: When editing, the page goes to 404 error page
- Bug Fixed: OpenEMIS Registration: The student's custom field for the field type "File" configured in OpenEMIS Core is not working in OpenEMIS Registration
- Bug Fixed: Migration fix : Renaming POCOR-7395 to run earlier as it affects other migration files
- Bug Fixed: Administration > Data Management > Copy: Infrastructure custom fields are not copied over
- Bug Fixed: Home Page > Workbench: Workbench for behaviour is not showing up for assign user in their profile
- Bug Fixed: Institutions > Students > Add: Other countries is not showing in the drop down list for address area and birthplace area
- Bug Fixed: Administration > System Setup > Custom Field: When deleting options for the checkbox field type under the institutions custom field, the page gives a successful message but records were not deleted
- Bug Fixed: Not able to delete users

### [3.94.0] - 2023-08-31
- Implemented: Develop APIs for OpenEMIS Core add student/staff/guardian functions
- Implemented: Develop updates for institution student and institution student absence APIs
- Implemented: Develop a function to copy Institution > Performance > Assessments from one academic period to another
- Bug Fixed: Administration > Data Management > Copy : Competencies
- Bug Fixed: Staff > Career > Attendances: The record did not get deleted even when successful message display
- Bug Fixed: Administration > Security > Groups > Edit Group: When editing the user group page, the records showing is different from the view page and instead it shows empty records
- Bug Fixed: Institutions > Students > Promote: There is no option for no grade when promoting student
- Bug Fixed: Institutions > Performance > Assessments: Report is showing empty for transferred students
- Bug Fixed: Administration > Data Management > Copy: Unable to copy shifts
- Bug Fixed: Institutions > Appointments > Positions: The column Institutions in the report when exporting Institutions Positions is showing wrong data
- Bug Fixed: Institutions > Staff > Add: When adding staff thru the APIs, core does not link staff to the institution
- Bug Fixed: Institutions > Students > General > Guardian: When clicking the following: Student Name, Students, Institution Name, Institution, the breadcrumbs do not work and it navigates to a page that says page not found
- Bug Fixed: Institutions > Students > Add: The system should allow the transferred for academic period 2022 to academic period 2023

### [3.93.0] - 2023-08-25
- Implemented: Develop Tertiary Education feature
- Implemented: Move copy function from Administration > System Setup > Education Structure to Data Management > Copy
- Implemented: Develop calendar holiday placeholders for school profiles
- Bug Fixed: Investigate what is filling up the Apache http logs
- Bug Fixed: Institutions > Cases: Assignee should not be able to see the cases in Personal > Cases
- Bug Fixed: Institutions > Students > Add: The student custom fields are not in order and the checkbox field type looks incorrect
- Bug Fixed: Students > Academic > Curriculars > Add: When adding curricular, the records are not showing even when there is a successful message
- Bug Fixed: Institutions > Appointments > Position: User is not able to import institutions positions as the error message of Shift is showing
- Bug Fixed: Administration > Workflows: When editing the workflow for Staff Leave, the Staff Leave type is not showing any options
- Bug Fixed: Reports > Institutions> Institution Position Summaries: The report is stuck in progress
- Bug Fixed: Administration > System Setup > Custom Field > Student: When deleting options for the checkbox field type under the student custom field, the page gives a successful message but records were not deleted

### [3.92.3] - 2023-08-23
- Bug Fixed: Institutions > Students > Add: External search tab is missing
- Bug Fixed: Institutions > Add page : System does not INSERT security group institutions when a new Institution is created

### [3.92.2] - 2023-08-22
- Bug Fixed: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 3 Fixes
- Bug Fixed: Administration > System Setup > Field Options > Extracurricular Types: Extracurricular should be removed
- Bug Fixed: Administrative > Meals: A 404 error is showing when adding the meal programme
- Bug Fixed: Institutions > Survey > Forms: There is no date field type displaying for student list questions even when it is a date field
- Bug Fixed: Reports > Staff: Staff Out of School: Report is stuck in progress
- Bug Fixed: Institutions > General > Shifts: Periods field dropdown is showing all periods that have been configured even though some periods is not in the date enabled and date disabled
- Bug Fixed: Administration > System Setup > Custom Field > Student: When deleting options for the checkbox field type under the student custom field, the page gives a successful message but records were not deleted
- Bug Fixed: Institutions > Academic > Subjects: The user is unable to add the same subject more than 1 time
- Bug Fixed: Institutions > Academic > Classes: User is not able to assign homeroom teachers
- Bug Fixed: API: Endpoint is not showing the label academic period and institution

### [3.92.1] - 2023-08-18
- Implemented: Develop changes to asset feature
- Implemented: Develop a function to add Case Escalation emails to Alerts
- Implemented: Move all textbook related field options under a separate textbook section heading
- Implemented: Develop a "Bonded Organisation" field for the scholarship feature
- Bug Fixed: Develop Institutions > Statistics > Standard: Student Attendance Summary Report(Rule to Calculate Daily Attendance/Absence)
- Bug Fixed: CLONE - SAME DB ARCHIVE : Institutions > Attendance > Staff page: The page is not showing correctly
- Bug Fixed: Swagger: Textbook API is not updated properly
- Bug Fixed: Report > UIS Statistics: Error Message when inserting queries
- Bug Fixed: Reports > Workflows: Report is stuck in progress
- Bug Fixed: Administration > Security > Groups > User Group: User Roles configured are not showing in the list
- Bug Fixed: Institutions > Students > General > Guardian: Not able to add guardian when adding via identity number
- Bug Fixed: Institutions > Performance > Report Cards: Unable to generate all
- Bug Fixed: Issues with copying the features in Administration > Data Management > Copy
- Bug Fixed: Administration > Profiles > Classes: When publishing the class profile, the page navigates to 404 error

### [3.92.0] - 2023-08-11
- Implemented: Improvements to the Case feature to allow users to add/update cases from the Personal module
- Bug Fixed: Institutions > Student/Staff > Export: The page goes to Bad Gateway
- Bug Fixed: Administrations > Profiles: Sort Institution Name in Ascending order
- Bug Fixed: Administration > Profile > Institutions: Number of classroom placeholder is not counting correctly
- Bug Fixed: Institutions > Students/Staffs > General > Language: There is an error in adding languages
- Bug Fixed: Institutions > Academic > Classes > Edit: The unit and course field has the asterisk "*" even though the fields are not mandatory
- Bug Fixed: Administration > Security > Groups: System is picking up the newly created institutions and adding them to user groups

### [3.91.1] - 2023-08-10
- Implemented: Improvements to the Case feature to allow adding comments to cases
- Implemented: Develop "External Data Source - Exams" config page for Pac SIMS
- Implemented: Make the room field non mandatory on the timetable schedule page
- Bug Fixed: Administration > Data Management > Copy: The system does not allow the copy as there is existing data. However, not all institutions have data updated.
- Bug Fixed: Institutions > Survey > Forms: Survey responses is not showing up in the interface
- Bug Fixed: Administration > Performance > Report Card: GPA is not accounting for unmarked subjects
- Bug Fixed: Develop permissions to allow the Qualifications tabs under the Professional menu for all users
- Bug Fixed: Reports > Students: Student Out of School Report generates blank
- Bug Fixed: Administration > Security > Roles: Even when permission for Administration > Trainings is enabled in Security > Role page, the user is unable to view the Trainings module under their profile
- Bug Fixed: Institutions > Performance > Report Cards: Unable to generate all
- Bug Fixed: Reports > Institutions > Guardians: The data in guardian reports is very few even though there is a lot of students who has guardians linked
- Bug Fixed: Institutions > Students > Bulk Transfer In: As a principal role, i am not able to see the list of students for bulk transfer

### [3.91.0] - 2023-08-04
- Implemented: Develop changed to the Institution > Examinations > Students page
- Implemented: Develop changed to the Administration > Examinations > Students page
- Implemented: Develop Staff Behaviour Report
- Implemented: Develop "External Data Source - Exams" config page for CXC
- Implemented: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 3
- Bug Fixed: Administrations > Communications > Alerts : Duplicated values are showing
- Bug Fixed: Administration > Custom Fields > Institutions: The custom field got mixed up when editing/adding an existing custom field
- Bug Fixed: Institutions > Students > Academic > Textbook: 404 error when viewing 
- Bug Fixed: Institutions > Performances > Report Cards : System should calculate GPA based on assessment periods that is in start and end date of report card
- Bug Fixed: Institutions > General > Overview > Edit: The system is checking against validation for mandatory coordinates and the length
- Bug Fixed: Reports > Workflow: The OpenEMIS ID column is not showing any data
- Bug Fixed: Institutions > Infrastructures > Overview: Error message is confusing
- Bug Fixed: Reports > Staff: The column Identity Type is showing the Identity Type Code

### [3.90.2] - 2023-08-01
- Implemented: Develop APIs for the Textbook feature
- Bug Fixed: Institutions > Student > Academic > Assessment: Archive button should be present even if student does not have archive

### [3.90.1] - 2023-07-27
- Bug Fixed: Institutions > Performance > Assessments: Assessment is showing SQL error message
- Bug Fixed: Institutions > Students > Academic > Curriculars: Bugs
- Bug Fixed: Institutions > Performance > Report Cards: Status started from Error however it went to Generated upon refresh
- Bug Fixed: Administration: User is able to see system setup even though they have no permission
- Bug Fixed: Administration: Student and teacher user can access other administration module page when there is no permission enabled part 2
- Bug Fixed: Institutions > Performance > Report Cards: 404 error when generating report cards
- Bug Fixed: Report > Staff > Staff report: The Nationality column is showing the ID instead of showing what is the nationality name
- Bug Fixed: Institutions/Directory > Add Staff/Student: Issues with adding by identity number
- Bug Fixed: Administration > System Setup > System Configuration: Student Settings is appearing twice
- Bug Fixed: Infrastructure > Overview: The system allows to add the size of building larger than the size of land
- Bug Fixed: Institutions > General > Shifts: The system allows to add inactive school as a second shift for other school
- Bug Fixed: Institutions > Students > Academic: There is an edit button even though the permission for the edit is disabled
- Bug Fixed: Institutions > Students > Academic > Curriculars: Order of fields should be in correct order
- Bug Fixed: Directory/Institution > Students/Staff: The identity type is not in order according to the configuration
- Bug Fixed: Response code should not be in the same file as email content configuration
- Bug Fixed: Administration > Survey > Forms > Recipients: The recipient page should show the correct data
- Bug Fixed: API: Unable to delete student attendance records
- Bug Fixed: SAME DB ARCHIVE : Institutions > Performance > Assessments > Archive page: The page is not showing any data

### [3.90.0] - 2023-07-18
- Implemented: Develop GPA feature
- Implemented: Changes to the Textbook feature
- Implemented: Develop "External Data Source - Exams" config page for OpenEMIS Exams
- Implemented: Develop a new "All Student Statuses" on the Assessment Periods page
- Bug Fixed: Institutions > Performance > Assessments: Users is still unable to edit past assessments or regenerate past student report cards
- Bug Fixed: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 1 Remainder
- Bug Fixed: Administration > Scholarships > Applications: 404 error when viewing and editing
- Bug Fixed: Institutions > Staff > Training > Application > Apply: The page goes to 404 error
- Bug Fixed: Institutions > Performance > Assessments: Report cannot generate and taking a long time

### [3.89.1] - 2023-07-11
- Bug Fixed: Institutions > Students > Undo: Changes to Behaviour for Withdraw and Transfer for Pending Cancellation
- Bug Fixed: Institutions > Performance > Outcomes > Import page: The user is not seeing any option to import outcomes
- Bug Fixed: Institutions > Performance > Assessments/Students > Academic > Assessments: Page is not showing latest assessment marks
- Bug Fixed: Institutions > Students > Profiles: Profile view permission is not working
- Bug Fixed: Administrations > System Setup > System Configurations > Student Settings : Allow users to enroll students to multiple institutions for import

### [3.89.0] - 2023-07-07
- Implemented: 2.16 Reports > Student Case Report
- Implemented: Develop a function to copy Institution > Performance > Competencies from one academic period to another
- Implemented: 2.11 Add workflow for staff behavior
- Implemented: Changes to the Meals feature
- Implemented: Add the Counselling feature to the Directory module
- Implemented: Development of OpenEMIS Core v2 APIs (CakePHP) as v4 APIs (Laravel) - Part 1
- Implemented: Rename "External Data Source" to "External Data Source - Identity"
- Implemented: Develop permissions to allow the License and Qualifications tabs under the Professional menu for all users
- Implemented: Develop changes to the Communication Alerts and Alert Rules pages
- Bug Fixed: Directory > Students: User is unable to delete students
- Bug Fixed: Administration: Student and teacher user can access other administration module page when there is no permission enabled
- Bug Fixed: Reports > Students > Special Needs : Changes to Special Needs report
- Bug Fixed: Institutions > Student > Academic > Curriculars: Side menu is hidden
- Bug Fixed: Institutions > General > Shifts: Shifts for the new academic period are not showing:
- Bug Fixed: Institution > Student > Academic > Behaviour: User is not able to see behaviour page
- Bug Fixed: Administration > Security > Roles: Permission is given to access the tab Administration > Performance > Assessments however user is not seeing the Assessments tab

### [3.88.0] - 2023-06-28
- Implemented: Convert language proficiency to field options
- Implemented: Develop changes to the student behaviour page
- Implemented: Develop an API to delete student attendance
- Implemented: Rename Associations to Houses
- Implemented: Develop "External Data Source - Exams" page
- Bug Fixed: Institutions > Students > Special Needs : Issues on Special needs feature
- Bug Fixed: Report > Institutions > Student Absences: Add type, education grade, report start date and report end date filters
- Bug Fixed: PHP fatal error: Out of memory allocation
- Bug Fixed: Institution > Student > Academic > Behaviour: User is not able to see behaviour page
- Bug Fixed: Reports > Staff: Staff Positions Report: Report is stuck in progress
- Bug Fixed: Institutions > Academic > Subjects > Add page: When education subject is set to NO, student that was once withdrawn or transferred from the current Institution and was enrolled back
- Bug Fixed: Institutions > Students > Academic: Hide extracurricular tab
- Bug Fixed: Institutions > Performance > Assessments: 404 error when clicking the assessment tab
- Bug Fixed: Institutions > Performances > Report Cards : System should update error status of both institution student report cards and report card processes tables
- Bug Fixed: Reports > Institutions: Institutions: Staff is stuck in progress
- Bug Fixed: Institutions > Survey > Forms: The view page does not match the Filter tab page
- Bug Fixed: Institutions > Survey > Forms: The survey created should be showing

### [3.87.4] - 2023-06-23
- Bug Fixed: Administration/Reports: Users are able to see Administration and Report module even when they have no permissions
- Bug Fixed: Administration: Student and teacher user can access administration module page when there is no permission enabled
- Bug Fixed: Institutions > Performances > Assessments : Subject teachers are unable to see/edit their subjects
- Bug Fixed: Institutions > Performance > Assessments: Admin/demo is unable to edit even it has super admin permission
- Bug Fixed: Institutions > Performance > Assessments: Homeroom teacher is unable to edit assessment

### [3.87.3] - 2023-06-21
- Bug Fixed: Institutions > Performances > Report Cards : System should update status of both institution student report cards and report card processes tables
- Bug Fixed: Institutions > Performance > Assessments: When user changes term in the filter, assessment periods and subjects are not filtered
- Bug Fixed: API: Institution API is not showing some fields
- Bug Fixed: Administration > System Setup > API: Student user can access API securities page

### [3.87.2] - 2023-06-20
- Bug Fixed: Institutions > Performance > Report Cards: Report Card page is not loading or very slow

### [3.87.1] - 2023-06-19
- Implemented: Develop a mechanism for past assessment period grades to be modified and to regenerate impacted report cards
- Implemented: Develop client ID UI for all OpenEMIS Core APIs v4
- Bug Fixed: Institutions > Behaviour > List page : Status is not showing correctly
- Bug Fixed: Institutions > Staff > Transfer: Security role is not updated
- Bug Fixed: Institutions > Report Cards > Comments: The staff is a homeroom teacher and a subject teacher however the staff is not able to see the subject tab
- Bug Fixed: Registration: The islands and countries are in alphabetical order
- Bug Fixed: Institutions > Behaviour > Students: Getting duplicate records
- Bug Fixed: API: User API not showing identity type name
- Bug Fixed: Institutions > Performance > Assessments : page load is generating thousands of database queries

### [3.87.0] - 2023-06-14
- Implemented: Development of JoLearn v4 API - institutions assessment grades
- Implemented: Develop client ID API for all OpenEMIS Core APIs v4
- Bug Fixed: Institutions > Performance > Assessments: The current assessment report is no longer showing the Assessment Period scores
- Bug Fixed: Institutions > Add Students: Unable to add student via identity number
- Bug Fixed: Institutions > Staff > Career > Leave Tab : System does not show archive button
- Bug Fixed: Institutions > Students > Academic > Assessments: Marks is not showing the correct marks but showing the total marks
- Bug Fixed: API: API/v4/users/{userID} is not returning identity type name
- Bug Fixed: Institutions > Performances > Outcomes : Page does not stop loading once user change selection to Default --Select-- value.

### [3.86.1] - 2023-06-12
- Bug Fixed: Institutions > Performance > Report Cards: Placeholder is not working
- Bug Fixed: Login: Login is causing high load on the CPU

### [3.86.0] - 2023-06-10
- Implemented: Develop standard Security Reports
- Implemented: Develop OpenEMIS Core textbook export
- Implemented: Create an Out Of School Staff Report
- Implemented: Develop changes to the student behaviour page
- Implemented: Add an Industry dropdown to the Employments feature
- Implemented: Update OpenEMIS Core Swagger API v4 documentation
- Implemented: Develop changes to the staff behaviour page
- Bug Fixed: Update the logic of Student Performance Summary Placeholders to fetch data from the transactional table
- Bug Fixed: Administration > System Configurations > Data Outliers: Maximum Student Number and Minimum student number validation not working
- Bug Fixed: Institutions > General > Profile > Students: Unable to publish generated student profiles
- Bug Fixed: Administration > Profile > Institution: Updates to placeholder
- Bug Fixed: Administration > Examination > Students: Multiple message appear when registering student
- Bug Fixed: Report > UIS Statistics: Data too long for column
- Bug Fixed: Report > Institution > Institution Positions Summary: Only staff with the current status of being assigned to the institution with active position should show in the report
- Bug Fixed: API: Users and subject API are getting error when retrieving
- Bug Fixed: Institutions > Performance > Report Cards: Placeholder is not working
- Bug Fixed: Institutions > Behaviour > Students: Existing behaviours are not showing status
- Bug Fixed: Institutions > Students > Academic > Assessments/Absences : Allow user to retrieve Student Archived data from these pages
- Bug Fixed: Institutions > Performance > Assessments: 404 error when clicking the assessment tab

### [3.85.1] - 2023-06-01
- Implemented: APIs to return the area levels from config items for Address Area and Birthplace Area
- Bug Fixed: Institutions > Performance > Assessments > Archive : Filters are incomplete
- Bug Fixed: API: When report card comment code ID is not in the params, the API failed to add the comment
- Bug Fixed: Institutions > Performance > Report Cards: Report card start and completed column does not show the date and time when report cards are generated

### [3.85.0] - 2023-05-30
- Implemented: 2.10 Reports > Staff > Requirements Report
- Implemented: Develop a function to copy risks from one academic period to another
- Implemented: 1.29 Develop a function to show percentage of data completion v2
- Implemented: Develop a function to copy Institution > Performance > Assessments from one academic period to another
- Implemented: Develop changes to Field Options to store in a database table
- Implemented: Development of JoLearn v4 API - institutions subjects staff
- Bug Fixed: Report > Data Quality: Data Quality should include Data Outliers Report
- Bug Fixed: Workbench : The system does not display Pending Issues (Open/Pending Approval) that are assigned to the user in Workbench
- Bug Fixed: Institutions > Appointment > Positions: User is unable to import positions
- Bug Fixed: Administration > Profile > Institution: Updates to placeholder
- Bug Fixed: Administration > Performance > Report Cards: Placeholder not updated
- Bug Fixed: Institutions > Performance > Assessments: Getting 404 error when editing assessment period and viewing assessment period
- Bug Fixed: Report > Workflow: Report should not get stuck in progress
- Bug Fixed: Reports > Surveys : Survey reports no longer work
- Bug Fixed: Institutions > Staff > General > Account: The page is not showing any security roles even when there positions assigned to users
- Bug Fixed: Institutions Positions Summaries: Report is also counting for unassigned staff for the active positions
- Bug Fixed: Registration: Institution API is not working
- Bug Fixed: Institutions > Performance > Report Cards: The status should change when the user click generate all button

### [3.84.1] - 2023-05-25
- Implemented: Develop a config items to specify the area level for Address Area and Birthplace Area
- Bug Fixed: Institution > Attendance > Students: When marking attendance to absence or late, the page roll all the way to the top
- Bug Fixed: Query : Query is frequently generated and is not optimised
- Bug Fixed: Administration > Localisation > Translation : Russian translation that are missing
- Bug Fixed: API: User should be able to order by descending
- Bug Fixed: Institutions > Infrastructure > Overview: Export should only show owner's institution
- Bug Fixed: Registration: Adding Institution Type and Area Level dropdown
- Bug Fixed: API: Subject teacher API not working

### [3.84.0] - 2023-05-19
- Implemented: Add Export button function - Institutions > Finances > Student Fees
- Implemented: Develop Curriculars feature
- Implemented: Develop additional custom filters for surveys: area and provider
- Implemented: Develop a function to merge and download all student report cards as a single PDF
- Implemented: Administration > Communications > Alert Rules: Emails should be sent out once
- Implemented: Develop APIs for Competencies
- Bug Fixed: Institutions > Academic > Feeders > Outgoing: Not able to configure feeders
- Bug Fixed: Administration > System Setup > Localisation > Translation: Link the translated words from database to their corresponding words in the interface
- Bug Fixed: Institutions > Student > Add: Able to add another user with existing identity number
- Bug Fixed: Report > Institution > Institution Positions: Report shows all area regardless of the area selected in the filter
- Bug Fixed: Report > Performance/Training/Survey/Rubric/Workflow: Area Education should be changed to Area Name
- Bug Fixed: Institutions > Students > Academic > Absences page: The page is not showing the correct data
- Bug Fixed: Administrations > Academic Period : Update on view Academic Periods List
- Bug Fixed: Institutions > Performance > Report Cards: PDF is not showing in one page
- Bug Fixed: Institutions > Performances > Assessments > Edit : Edit button is hidden for normal users even though the permission is granted and current date falls between date enabled/disabled

### [3.83.1] - 2023-05-10
- Bug Fixed: Students > General > Attachment page: 404 error when downloading attachment
- Bug Fixed: Registration: Custom fields API need to be arranged in order based on the interface
- Bug Fixed: Administration > Communications > Alert Rules: Emails are still being sent out even when Alert Rules are disabled
- Bug Fixed: API: staff API is not having staff type name
- Bug Fixed: Report > Institution/Staff/Student: Area Education should be changed to Area Name
- Bug Fixed: Administration > Performance > Assessments > Add/Edit Assessments Periods: Unable to click on the dropdown for grading type
- Bug Fixed: Administration/Institutions > Profile > Institutions: Adding and changing of placeholders

### [3.83.0] - 2023-05-08
- Implemented: Change the details of the Linked Records in Institution > Cases
- Implemented: Administrations > Profiles > Students : Develop additional placeholders for student transcript
- Implemented: Develop a function to view student report cards on the server
- Implemented: Hide the Administration > Data Management > Connection menu item
- Bug Fixed: Institutions > Assessments/Competencies > Student records missing when change grading type from marks to grades
- Bug Fixed: Administration > Textbook: Configuration was changed after saved.
- Bug Fixed: Institutions > Students > Student1 > Academic > Subject: The total marks are calculating total marks based on new institutions even if user is filtering against an old institution
- Bug Fixed: Institutions > Students: End date is not reflected in database
- Bug Fixed: Institutions > Performance > Report Cards > PDF: Corrections to pdf
- Bug Fixed: Institutions > Profiles > Institution: Correction to Institutions template
- Bug Fixed: Users API: Limit and Page params are not working correctly
- Bug Fixed: Institutions > Performance > Report Cards: Unable to publish report card and download pdf is not working
- Bug Fixed: Registrations: Number custom field is not working
- Bug Fixed: Institutions > Students > Add: Students are unable to be added to any Education Grade
- Bug Fixed: Administration > System Setup > Themes: Unable to access page
- Bug Fixed: Report > Institutions > Positions: Change Positions to Institution Positions
- Bug Fixed: Administration > Administrative Boundaries: Not able to delete Area - Administrative under Administrative Boundaries

### [3.82.0] - 2023-04-27
- Bug Fixed: Unable to install OpenEMIS
- Bug Fixed: Summary Tables not populating
- Bug Fixed: Administration > Data Management > Copy > Features: Infrastructure: Change the system logic to only copy institutions that has Infrastructure last year but none this year
- Bug Fixed: Institutions > Performances > Assessments > Export file: if user logs in in English, report generated is supposed to be in English
- Bug Fixed: Institutions > Students > Add: The validation messages for Search by Identity Number is appearing in the wrong location.
- Bug Fixed: Institutions > Statistics > Standard Report : Student Absences Types: Data in report is incorrect

### [3.81.0] - 2023-04-21
- Implemented: Develop student profile placeholders
- Implemented: Develop API for report card comments
- Bug Fixed: Administration > Security > Users > Account > Roles: Homeroom teacher role gets assigned to position which do not have homeroom teacher permissions
- Bug Fixed: Institutions > Statistics > Standard Report : Student Absences: Data in report is incorrect
- Bug Fixed: Institutions > Students > Overview: The system will show 404 error to students that were once added by OpenEMIS Identity.
- Bug Fixed: Institutions > Attendance/Assessments > Archive : System should allow user to export archived data
- Bug Fixed: API: Data retrieved in API and in the database do not match
- Bug Fixed: Registrations: Email should show only the first name
- Bug Fixed: Reports > Institutions > Institutions Position Summaries: Report is stuck in progress

### [3.80.5] - 2023-04-18
- Implemented: Develop additional placeholders for preschool competences report card
- Bug Fixed: Institutions > Students > Add page: The system regenerate an existing OpenEMIS ID for existing student
- Bug Fixed: Reports > Institutions > Institutions: The report generated does not show all institutions
- Bug Fixed: Institutions > Survey > Forms: Unable to add more questions and the assignee changes to unassigned

### [3.80.4] - 2023-04-14
- Implemented: The ability to assign or remove Homeroom Teacher to staff after assignment
- Implemented: Develop a page to track all processed student report cards
- Bug Fixed: Reset Password Email : Include a space between the first two paragraphs
- Bug Fixed: Administration > Risks: Error encountered when generating risks for all Institutions
- Bug Fixed: Institutions > Students > Guardians tab > Add Guardians : Left menu collapses and header components went missing
- Bug Fixed: Institutions > Delete > Institution Association Records : Academic Periods and Institution Custom fields should not show in the list of Institution Association Records
- Bug Fixed: Institution > Performance > Assessments > Export page: Report generation is taking too long
- Bug Fixed: Report > Custom: Custom reports cannot be generated
- Bug Fixed: Administration > Security > Groups: Unable to add users
- Bug Fixed: Institutions > Statistics > Standard Report : Marks Entered by Staff: Report is not showing all subjects
- Bug Fixed: API: Institutions/positions returns no data
- Bug Fixed: Reports > Institutions > Positions: Report is stuck in progress
- Bug Fixed: Registration: Develop a function to read the OTP and confirmation email content from config file
- Bug Fixed: Institutions > Attendance > Students : System keeps adding records into table instead of inserting

### [3.80.3] - 2023-04-06
- Bug Fixed: Reports > Students/Staff: Students/Staff Photo unable to download when report is created
- Bug Fixed: Institutions > Performance > Assessments > Archive: Change the page design
- Bug Fixed: Institutions > Students: The system allows user to chose any grades
- Bug Fixed: Administration > Security > Groups > User Groups > View Page: The page is not showing the list of institutions added
- Bug Fixed: Education Grade API: Filter education grade by institution
- Bug Fixed: Reports > Staff > Staff Subjects: Report is stuck in progress
- Bug Fixed: Registration: Creates dropdown and checkbox in Registration
- Bug Fixed: Security > Groups > Users Group > Delete Users: Page is not showing any information
- Bug Fixed: Institutions > Survey > Forms: The page is not showing edit button for OPEN status survey.

### [3.80.2] - 2023-04-04
- Implemented: 2.13 Add on screen help for modules tabs and fields
- Bug Fixed: Administration > System Setup > Education Structure page: Unable to delete records even though the interface is showing no associated records
- Bug Fixed: Administration > Profile > Institution: Corrections to placeholders
- Bug Fixed: Institutions > Academic > Classes > Add: The system shows a message indicating that there are no shifts configured
- Bug Fixed: Institutions > Staff: Username is empty

### [3.80.1] - 2023-03-30
- Implemented: 2.11 Add workflow for student behavior
- Implemented: Improvement of CSPD integration with OpenEMIS
- Implemented: Update Swagger for Administration > System Setup > APIs > Credentials page
- Bug Fixed: Administration > Training > Courses: Unable to add
- Bug Fixed: Institutions > Attendance > Staff page: Not Updating the correct information
- Bug Fixed: Institutions > Academic > Classes: The system should retrieve the list of ALL Staff that is assigned to a Teaching position. Places to check if the staff is assigned to a Teaching position
- Bug Fixed: Reports > Staff > Staff Subjects: Report is stuck in progress
- Bug Fixed: Institutions > Students: OpenEMIS ID did not auto generate but it captures the wrong OpenEMIS ID
- Bug Fixed: Institutions > Staff > Transfer: 404 error when transferring staff
- Bug Fixed: Administration > Performance > Assessment: Subjects added in assessment templates are not showing in assessment periods subjects
- Bug Fixed: Institutions > Delete page: Not able to delete even when associated records is 0

### [3.80.0] - 2023-03-23
- Implemented: Develop school profile placeholders
- Implemented: Move grade from add position page to add staff page
- Implemented: Add 2 extra column for class unit and class course
- Implemented: Changes to the Administration > System Setup > APIs > Credentials page
- Bug Fixed: Administrations > System Setup > Field Options: The limit character is at 50 now
- Bug Fixed: Administration > Security > Roles page: When permission is enable to edit/add, user is still unable to edit/add
- Bug Fixed: Administration > Workflows > Rules : Unmarked attendances should be triggered only once a day
- Bug Fixed: Institutions > Staff > Add: When adding staff, security group users in institution staff table is null
- Bug Fixed: Institutions > Staff > Add page: The page does not navigate to other pages
- Bug Fixed: Institutions > Students > Counselling > Add: 504 error when adding
- Bug Fixed: Institutions > Performance > Assessments: Data is showing boxes and funny characters
- Bug Fixed: Institutions > Survey > Forms: Unable to see all/newly created surveys

### [3.79.1] - 2023-03-17
- Implemented: Changes to Data Archiving feature in OpenEMIS Core - Part III
- Implemented: Reports > Institutions : Develop Student Absences per Day report
- Bug Fixed: Institutions > Performance > Report Cards : Font/Cell stylings are not the same as Excel
- Bug Fixed: Reports > Staff > Staff Subjects: Report is empty
- Bug Fixed: Follow up to APIs for WebGIS
- Bug Fixed: Institutions > Staff > Add: Staff details should be populated
- Bug Fixed: API(Registration)- User needs to have an email in core to register students
- Bug Fixed: Institutions > Survey > Forms: User is still able to edit the survey form even when the date is not within the date enabled and date disabled.
- Bug Fixed: OpenEMIS Registrations- Unable to register students
- Bug Fixed: Institutions > Academics > Programmes > Add: The page shows a 404 error when adding programme.
- Bug Fixed: OpenEMIS Registrations- Filter by identity number is not showing education grade

### [3.79.0] - 2023-03-08
- Implemented: Add 'Modified by' from the Student Report Card comments page as a Placeholder in Student Report Card template
- Implemented: Move the copy functions Academic Periods to Data Management
- Implemented: Update APIs documentation based on Registrations APIs
- Bug Fixed: Report > Institutions > Positions: Report is stuck in progress
- Bug Fixed: Institutions > Attendance > Student: Absence is not reflecting in institution student absences
- Bug Fixed: Reports > Custom: Accumulative Student Marks per Grade and Subject getting 404 error
- Bug Fixed: Administration > Communication > Alert: Message body does not follow what is configured in message
- Bug Fixed: Institutions > Students > Academic > Absences: Changes to the report
- Bug Fixed: API: Institution is not found
- Bug Fixed: Institutions > Staff: 404 is showing
- Bug Fixed: Institutions > Students/Staff > Add page: When user is using an non existent OpenEMIS ID to search for user, the systems returns a list of user under External Search page.
- Bug Fixed: Develop APIs for Registrations(12)
- Bug Fixed: Institutions > Students > Import page: The system does not allow to import students due to some foreign key error
- Bug Fixed: Migration Script : Configuration for Student Admission from OpenEMIS Registrations

### [3.78.2] - 2023-03-02
- Implemented: Develop APIs for Registrations
- Implemented: Develop keys for all OpenEMIS Core APIs v4
- Bug Fixed: Administration > Profile > Classes: Report is stuck in progress
- Bug Fixed: Administration > System Setup > Field Options: Staff Position Titles: There are no options under the field for staff position categories even when staff position categories are configured
- Bug Fixed: Institution > Students page: The drop-down list for the education grades is not in order
- Bug Fixed: Administrations > Data Management > Archive : Errors when Archiving data
- Bug Fixed: Reports > Institution > Staff Attendance report: The fields to generate the report and the report itself do not match
- Bug Fixed: Update API credentials table to include API Key column
- Bug Fixed: Appointments > Positions: Institution Positions is showing duplicates
- Bug Fixed: Institutions > Students > Transfer: 404 error when transferring a student
- Bug Fixed: Institutions > Students > Academic > Absences: The page is showing duplicate records
- Bug Fixed: Administrations > Attendances: The system allows user to delete periods.

### [3.78.1] - 2023-02-28
- Implemented: Develop Institutions > Statistics > Standard: Student Attendance Summary Report
- Implemented: Design changes to add staff and student
- Bug Fixed: Administration > Communication > Alert: Alerts > Attendance doesn't seem to be working
- Bug Fixed: Institution > Profile > Institution: Report is stuck in progress
- Bug Fixed: Implement database foreign keys for OpenEMIS Core-Fixing 404 errors
- Bug Fixed: Adding of foreign keys back
- Bug Fixed: Administration > Data Management > Archive: Feature name is not showing
- Bug Fixed: Add academic period ID to institutions grade table
- Bug Fixed: Institutions/Directory > Students/Staff/Users > Add page : System is able to add users with no mandatory fields added
- Bug Fixed: Institutions > Staff > Import: The page shows a 404 error when clicking the download button for Staff Import

### [3.78.0] - 2023-02-21
- Implemented: Enhance the usability of the Admin > Security > Groups
- Bug Fixed: Institutions > Staff > Change of Start Date : Upon submission, system adds an End Date to staff position
- Bug Fixed: Institution > Survey > Forms: User is getting 404 error when setting the academic period
- Bug Fixed: Institution > Performance > Assessments > Export: Getting 404 error
- Bug Fixed: Institutions > Appointment > Positions > Add: Shift field does not show the shift name
- Bug Fixed: Administration > Security > Roles > Add: Adds a validation if the security roles code exists
- Bug Fixed: Personal > Staff > Career > Leave page: Users are unable to add or submit their leave requests even when permission is given
- Bug Fixed: Administrations > Security > User Groups : Issue with assigning User groups to users
- Bug Fixed: Administration > System Setup > Administrative Boundaries > Area Levels: The dropdown list in is in alphabetical order
- Bug Fixed: Institutions > Staff > Staff1 > Position: When approving end of assignment, user is getting 404 error

### [3.77.11] - 2023-02-13
- Implemented: Develop APIs for TDSM
- Bug Fixed: Institutions > Staff > Add: Homeroom teacher role is not added when teacher is adding
- Bug Fixed: Institutions > Appointment > Positions: Shift field should show according to the Institution shift level
- Bug Fixed: Institutions > Attendance > Students: The user should be able to change the status of attendance
- Bug Fixed: Report > Institution/Staff: Report are stuck in progress

### [3.77.10] - 2023-02-08
- Implemented: Develop a migration script to create a summary table for student marks grouped by student and subject
- Implemented: Move homeroom teacher from add position page to add staff page
- Bug Fixed: Institution > Performance > Assessments: The assessment marks for the student in the report and the assessment page are not the same
- Bug Fixed: Institutions > Students > Undo: Changes to Behaviour for Withdrawal and Transfer
- Bug Fixed: Institutions > Students > Withdraw: Message should show "Student is already enrolled"
- Bug Fixed: Administration > Security > Roles > System Group > Add page: 404 error was shown when trying to add a new security role
- Bug Fixed: Institutions > Attendance > Student: Students are not appearing
- Bug Fixed: Institutions: Unable to delete institutions
- Bug Fixed: Institutions > Performance > Report Cards: Students from a different grade are showing even though they are of a different grade

### [3.77.9] - 2023-02-01
- Implemented: 2.06 Reports > Staff > Monthly Report (Hazare Report)
- Implemented: Develop new reports : Reports > Surveys > Tables and Reports > Surveys > Tables
- Implemented: Institutions > Performance > Report Cards: Past teacher is still showing in the report card
- Implemented: Develop a migration script to create a summary table for student marks per grade and subject for all area levels
- Bug Fixed: Institutions > Infrastructure > Overview: End date should show when status is end of usage
- Bug Fixed: Institutions > Performances > Assessments > Archive Page: No data is showing
- Bug Fixed: Institutions > Students > Withdraw: Student is having double enrolled status
- Bug Fixed: Directory > Students/Staff > Nationalities: Unable to delete nationalities and user
- Bug Fixed: Reports > Institutions > Positions: The column "title" in the report is not showing the full naming of the position
- Bug Fixed: Administration > System Setup > Field Options > Student Behaviour: A 404 error was shown when deleting categories
- Bug Fixed: Institutions > Students > Add: Subjects are showing even when auto allocation is set to no
- Bug Fixed: Institutions > Performance > Report Cards: 404 error when generating report card
- Bug Fixed: Report > Institution: UIS should not be inside

### [3.77.8] - 2023-01-26
- Implemented: Create swagger API v4 documentation
- Bug Fixed: Institutions > Students > Academic > Assessments tab: Some changes to Assessment tab
- Bug Fixed: Report: Report format filter should be listed below all other filters
- Bug Fixed: Directory > Students > Academic > Report Cards > View: View details showing wrong details
- Bug Fixed: Administration > Security > Groups > User Groups > List page: The list page header does not show the user group naming
- Bug Fixed: Institutions > Students/Staff: User should be able to search for students and staffs in Internal Search

### [3.77.7] - 2023-01-20
- Bug Fixed: Institution > Staff > Timetables: User is having issue with staffs not being able to view their timetable under Institution > Staff > Timetables
- Bug Fixed: Institutions > Performance > Assessments: Student that is transferred from School A to School B back to School A is not appearing for one of the subjects that it has marks on
- Bug Fixed: Administration > System Setup > Configurations > Coordinates: Length validation issue
- Bug Fixed: Institutions > Statistics > Standard Report : Marks Entered by Staff: Report is showing wrong data
- Bug Fixed: Institutions > Students > Add: Students that are added are not added to the student user group
- Bug Fixed: Institutions > Attendance > Shift: Slowness when loading
- Bug Fixed: Personal/Institutions/Directory > Accounts : System should Insert into user activities table when there is an update on the username and password fields
- Bug Fixed: Institutions > Add Page : System throws error message when creating an institution

### [3.77.6] - 2023-01-17
- Bug Fixed: Institutions > Performance > Student Report Cards: Report card are still showing
- Bug Fixed: Institution > Attendance > Staff page: All users are not showing in the Institution > Attendance > Staff page list even though there are shifts assigned to them.
- Bug Fixed: Administration > Security > Group > User Groups page: A 404 error is showing when clicking/editing some users groups
- Bug Fixed: Institutions > Staff > Add: When adding staff as Principal, the security role of Principal is not given

### [3.77.5] - 2023-01-13
- Bug Fixed : Institutions > Staff > Add: User added in the wrong security group

### [3.77.4] - 2023-01-12
- Implemented: Generate UIS Report from OpenEMIS Core
- Implemented: Institutions > Shifts : Include multi select box for period
- Implemented: Update design to select feature for Data Archiving in OpenEMIS Core
- Bug Fixed: Institutions > Performance > Report Cards: Report card is not reflecting the time zone set in System Configuration
- Bug Fixed: Dependency POCOR-7023 : Attendance query is causing huge server load and eventually timeout.
- Bug Fixed: Reports > Student > Contacts: Report is stuck in progress
- Bug Fixed: Personal/Institutions/Directory > Accounts : System should Insert into user activities table when there is an update on the username and password fields
- Bug Fixed: Institutions > Performance > Report Cards: Generate all button missing for super admin
- Bug Fixed: Institutions > Attendance > Student: the system was setting absence type ID column to 0 and student absence reason ID to NULL in the institution student absence details
- Bug Fixed: Institution > Students > Academic > Absences: Student Absences showing record when the student is not marked as absent
- Bug Fixed: Follow up to Add additional triggers for the Add Class and Update Class Webhooks
- Bug Fixed: Institutions > Survey > Forms: Assignee field should be below status field
- Bug Fixed: Institutions > Students > Add: User is unable to add students
- Bug Fixed: Institution > Survey: Survey uploaded does not display the changes in newer version of OpenEMIS Core
- Bug Fixed: Reports > Custom: Getting No Options for both Education Grade and Education Subject

### [3.77.3] - 2023-01-10
- Bug Fixed: Login Page : 404 error in login page (Login with 2FA enabled and SSO Enabled)
- Bug Fixed: Administrations > Authentications: When the user enters their username and password, the OTP page URL has a base64 string which contains their username and password.

### [3.77.2] - 2023-01-09
- Implemented: Institutions > Calendar : For half day school closure, include start/end time and Shift
- Implemented: Add additional triggers for the Add Class and Update Class Webhooks
- Bug Fixed: Administrations > Security > Groups > Edit/Save : Redesign page
- Bug Fixed: Directory: Unable to delete records and getting 404 error
- Bug Fixed: Administration > Security > Users: Getting 404 error when creating user in user group
- Bug Fixed: Administration > Security > Users: Getting 404 error when searching user in user group

### [3.77.1] - 2023-01-06
- Implemented: Add School Type, Grade, and Subject filters to Custom Reports
- Implemented: Develop a function for two factor authentication (email)
- Bug Fixed: Institutions > Attendance > Students: Unable to change absence > excused/unexcused to other types of attendances
- Bug Fixed: Institutions > Students > Pending Transfer Out: 404 error when approving cancellation
- Bug Fixed: OpenEMIS Core 404 page is showing the header bar

### [3.77.0] - 2023-01-03
- Implemented: Develop APIs for WebGIS
- Implemented: When adding guardians to existing students we need to be able to be able to initiate the new workflow to conduct an internal and external search
- Bug Fixed: Report > Institution > Class attendance marked: Report generated is showing that there is no marked attendance
- Bug Fixed: Institutions > Performance > Report Cards: Report is stuck in progress
- Bug Fixed: Institutions > Attendance > Students: Students are marked but the attendance are not recorded in institution class attendance records
- Bug Fixed: Institutions > Performance > Report Cards: Past teachers are shown in the student report cards assessment tab

### [3.76.10] - 2022-12-28
- Bug Fixed: Report > Institution > Class Attendance Marked Summary: Creation of new summary table and update existing query
- Bug Fixed: Homepage > Workbench : System does not display workflows that are not assigned to user
- Bug Fixed: Institutions > Academic > Subjects > Add: Creative Arts subject is not supposed to be shown
- Bug Fixed: Institutions > Student > Academic > Subject: Student is actually assigned to the following subjects even when withdrawn
- Bug Fixed: Administration > Survey > Forms > Status > Edit page: The system gives a 404 error upon editing survey form dates
- Bug Fixed: Institution > Report Cards > Comment: Homeroom teachers users in general are unable to see the edit button
- Bug Fixed: Institutions > Students > Pending transfer in/Pending transfer out > Search-Getting 404 error
- Bug Fixed: Institutions > Academic > Students > Special Needs > Diagnostics: Attachments field should be optional and not mandatory
- Bug Fixed: Institutions > Students/Staff > Add: Birthplace area and address area are not displayed properly when doing internal search from directory
- Bug Fixed: Institutions > Students: User should be able to add students even when custom fields are not set up in page

### [3.76.9] - 2022-12-21
- Implemented: Add a shift filter to the staff attendance page
- Bug Fixed: Institutions > Academic > Subjects > Edit Page : All fields are blank in Edit page even though there are values
- Bug Fixed: Institutions > Students > External Search/Internal Search: Multiple table lines are found
- Bug Fixed: Institutions > Academic > Subjects: User is able to add Subjects that do not point to the Education Grade
- Bug Fixed: Institution > Students/Staff: Birthplace area and address area are not saved when internal search from directory
- Bug Fixed: Institutions > Staff > Career > Position: Change of shift assignment is creating duplicate shifts
- Bug Fixed: Institution > Add page: There is an error in adding a new institution
- Bug Fixed: Institutions > Student > Add page: Page keeps loading
- Bug Fixed: Directory > Student: Email should be editable
- Bug Fixed: Institutions > Performance > Report Cards: User is getting 404 error when opening report cards
- Bug Fixed: Administration > Security > Groups > User Group > Add: Cannot find user when searching

### [3.76.8] - 2022-12-19
- Bug Fixed: Institution > List page AND Institutions > Students/Staff List pages: Thumbnails are not displaying
- Bug Fixed: Institutions > Academic > Subjects: Unable to unassign students from multigrade class subjects

### [3.76.7] - 2022-12-19
- Bug Fixed: Institutions > Staff > Staff1 > Position: When approving end of assignment, user is getting 404 error
- Bug Fixed: Institution > Student > Promote/Repeat individual page: The system gives a 404 error when promoting students individually
- Bug Fixed: Administration > Performance > Assessment > Edit page: The subject is not showing in the database
- Bug Fixed: Institutions > Performance > Report Cards: Unable to generate all/download all for some roles
- Bug Fixed: Institutions > Staff > Add: Unable to add staff

### [3.76.6] - 2022-12-14
- Bug Fixed: Develop a student report card absence configuration- Only show absences for the current academic period page
 
### [3.76.5] - 2022-12-13
- Implemented: Develop a student report card absence configuration page
- Bug Fixed: Institution > Academic > Subjects: Institution subject students and institution subjects data do not match
- Bug Fixed: API: API should filter by the academic period ID that was passed and should show institution classes _id
- Bug Fixed: Institution > Performance > Outcomes: When the user selects the "-- Select --" to delete the record, the system is supposed to save.
- Bug Fixed: Administrations > System Setup > System Configurations > Columns for Staff/Student/Directory List page : Identity Number Edit issue
- Bug Fixed: Institutions > Staff > Add: Unable to add staff
- Bug Fixed: Increasing the size of the Criteria Name column from 1,000 to 1,500

### [3.76.4] - 2022-12-09
- Implemented: When adding guardians to new students we need to be able to add multiple guardians
- Bug Fixed: Institutions > Performance > Report Cards: Email is not sent
- Bug Fixed: Institutions > Performances > Report Cards: Modified time shows incorrect timing
- Bug Fixed: Add User : If user is added from Internal Search username and password should be read-only
- Bug Fixed: Directory and Institutions > Students/Staff- When entering Identity Number or OpenEMIS ID, fields should not be mandatory

### [3.76.3] - 2022-12-07
- Bug Fixed: Institutions > Academic > Classes: The system removes the count of students if the students are promoted/graduated/repeated
- Bug Fixed: Administration > Report Card > Comments: Only the institution Inagua All Age is affected where any roles besides super admin cannot comment
- Bug Fixed: Directory/Institution > Students/Staff: Follow-ups for POCOR-5672
- Bug Fixed: Develop a function to download Student Report Cards in Excel format
- Bug Fixed: Institutions > Performance > Report Cards: Unable to generate or download even when permission is given
- Bug Fixed: Migration Script: Import bypass the existing outcome_criterias.name column's limit size of 500 to 1000

### [3.76.2] - 2022-12-01
- Implemented: Develop a function to download Student Report Cards in Excel format
- Bug Fixed: Administration > Performance > Competencies: Education programme becomes empty when selected
- Bug Fixed: Institutions > Performance > Report Cards: Pdf configuration is set to one but it is printing two worksheets

### [3.76.1] - 2022-11-29
- Bug Fixed: Administration > System Setup > Configurations: Student Webhook is not showing custom fields
- Bug Fixed: Directory > Students > Academic > Report Cards tab: Report card is published but cannot see details
- Bug Fixed: Institutions > Performance > Report Cards: Download button that disappears and then reappears
- Bug Fixed: Institution > Performance > Report Cards: Download all is not working
- Bug Fixed: Administration > Performance > Report Cards: Pages should change to sheets
- Bug Fixed: API: API should return education grade ID and education subject ID

### [3.76.0] - 2022-11-24
- Implemented: Record validation when adding guardians
- Implemented: Implement database foreign keys for OpenEMIS Core

### [3.75.38] - 2022-11-23
- Implemented: Develop Summary Tables for Web GIS
- Bug Fixed: API : Add validation if class ID does not match institution ID
- Bug Fixed: Institutions > Performance > Report Cards: Report formatting for pdf and excel is different
- Bug Fixed: Institutions > Subjects > Add page : System allows user to add subjects for the wrong grade and class
- Bug Fixed: Institutions > Students > Overview: Student email should be able to be edited

### [3.75.37] - 2022-11-16
- Bug Fixed: Report > Institution > Institutions Summary Report: Report is not having correct format
- Bug Fixed: Administration > Survey > Forms: Dropdown field for the 'survey form section' is not showing the list of the survey section.
- Bug Fixed: Institutions > Survey > Forms: Survey form does not appear when a new institution is added
- Bug Fixed: Identity the source of this query
- Bug Fixed: Institutions > General > Map: URL is redirected to the wrong page
- Bug Fixed: Institution class students: Retrieve 18013660 rows(Happening when session ends)

### [3.75.36] - 2022-11-09
- Implemented: Create Placeholder for Student Report Card to display user that enters marks and comments
- Implemented: Change to the OpenEMIS Core Special Needs feature
- Implemented: Update an existing Report: Institution Positions
- Implemented: Develop gender placeholder in student report card
- Implemented: Change to the OpenEMIS Core Special Needs feature(Plan)
- Bug Fixed: Institution > Performance > Report Card: User should be allow to email all pdf or email all excels
- Bug Fixed: Institutions > Appointment > Positions: User is able to add positions that is inactive
- Bug Fixed: Institutions > Dashboard: Dashboard are not reflecting Student Attendance correctly
- Bug Fixed: Institutions > Staff > Transfer: Assignee is not showing during Pending transfer step
- Bug Fixed: Institutions > Attendance > Student: System should update the record in institution student absence days AND institution student absence details correctly
- Bug Fixed: Institutions > Performance > Report Cards: Report card generated is showing the wrong number for attendance
- Bug Fixed: Institutions > Students > Transfer: Assignee option is not accurate
- Bug Fixed: Administration > System Setup > Configurations > Coordination: Mandatory fields set to false but it is still mandatory
- Bug Fixed: Institutions > Survey > Forms > Export: Report is showing double records

### [3.75.35] - 2022-11-02
- Bug Fixed: Institution class students: Retrieve 18013660 rows

### [3.75.34] - 2022-11-01
- Implemented: Develop a "preferred name" student report card placeholder
- Bug Fixed: Institutions > Student > Transfer: Assignee is not showing during Pending transfer step
- Bug Fixed: Institutions > Staff > Career > Attendance: End of assignment staff cannot view attendances
- Bug Fixed: Reports > Students > Students: Report get stuck in progress
- Bug Fixed: Institutions > Student > Bulk Transfer: Changes to bulk transfer
- Bug Fixed: Institutions > Profile > Classes: Missing linkage in the existing query for populating report student assessment summary table
- Implemented: Develop a new Report: Institution Positions Summaries
- Implemented: Update an existing Page: Field Option - Staff Position Titles
- Bug Fixed: Institution > Attendance > Students: Archive is getting 404 error

### [3.75.33] - 2022-10-20
- Implemented: Enhance the usability of the Admin > Security > Users
- Bug Fixed: Institutions > Report Cards > Comments: Sees error message
- Bug Fixed: Institutions > Statistics > Standard Report : Marks Entered by Staff: Missing grades and showing minus signs
- Bug Fixed: Institutions > Staff > Career > Positions > Change of shift: Getting 404 error
- Bug Fixed: Institution > Academic > Classes: Staff list is showing non academic staffs
- Bug Fixed: Administration > Survey > Status tab > Update page: System should UPDATE instead of DELETE records
- Bug Fixed: Report > Survey > Forms: An option to generate a report for surveys that are closed
- Bug Fixed: Administration > Performance > Assessment: Template cannot be open

### [3.75.32] - 2022-10-13
- Implemented: Develop a new Field Option - Staff Position Categories
- Bug Fixed: Report > Institution > Infrastructure: Changes to the Infrastructure Report
- Bug Fixed: Institutions: Validation for single institution
- Bug Fixed: Institutions > Dashboard: Dashboard are not reflecting Staff Attendance
- Bug Fixed: API : Validation to add student should be the same as Interface
- Bug Fixed: Institutions > Survey > Forms: Unable to import non mandatory survey questions
- Bug Fixed: Institution > Survey > Form: Unable to save
- Bug Fixed: Report > Institution: Student Attendance Summary Report is Empty
- Bug Fixed: Administration > Survey > Forms: System removes old records from the institution surveys

### [3.75.31.2] - 2022-10-11
- Bug Fixed: Institutions > Students > Export: Students that are Repeated last year and Enrolled this year should show Enrolled (Repeater) in the report

### [3.75.31.1] - 2022-10-11
- Bug Fixed: Administrations > Workflow > Actions tab : Institution > Pending Student Transfer: Changes in workflow
- Bug Fixed: Institutions > Students > Student1 > Academic > Assessment: It should show the current and past assessment marks even from other institutions
- Bug Fixed: Institutions > Students : Bulk Transfer for Enrolled students are showing the wrong results for "Next Grade" field

### [3.75.31] - 2022-09-29
- Bug Fixed: Reports > Institution > Class Attendance Marked Summary Report: Report is empty
- Bug Fixed: Institutions > Academic > Programmes > Delete Grades: When the system restricts the delete, the system counts Institution Students that are holding Enrolled status only

### [3.75.30] - 2022-09-27
- Bug Fixed: System Performance for queries-Assessment page that is generating thousands of database queries per click
- Bug Fixed: Ensure that Assignee field is added to all Add page that has workflows
- Bug Fixed: Develop a class profile feature for Institution > Profile
- Bug Fixed: Administration > Profile > Classes: 404 error when trying to generate this profile for previous academic period
- Bug Fixed: Institutions > Student > Transfer: Unable to add Institution Positions
- Bug Fixed: Institutions > Students > Bulk Transfer: Issues in Bulk transfer page

### [3.75.29] - 2022-09-22
- Bug Fixed: Report > Students > Subject and Book List: Education grade is not filtering by Institution
- Bug Fixed: Institution > Student > Academic: Assessments should show all past and current Assessment records
- Bug Fixed: Reports > Students > Students: Students are not reflecting correctly
- Bug Fixed: Institution > Academic > Programmes: Able to delete programmes when classes for the programmes still exist
- Bug Fixed: Institution > Survey: Surveys are not appearing
- Bug Fixed: Institutions > Staff List page > Edit : System does not trigger any workflow for editing staff
- Bug Fixed: Institutions > Students > Add: When trying to add a new student from the Institution tab, the system assigns a small integer that does not follow the OpenEMIS ID logic
- Bug Fixed: Institutions > Performance > Report Cards: Create placeholders for both education subjects and institution subjects

### [3.75.28] - 2022-09-15
- Bug Fixed: Institution > Students > Transfer: Education Grade is Empty Even Though There are Students in that specific year
- Bug Fixed: Implement database foreign keys for OpenEMIS Core-Issues raised
- Bug Fixed: API: User with OpenEMIS ID 2488140537 has no academic history records, but he has marks in 7 different grades.
- Bug Fixed: Institutions > Student > Bulk Transfer: Assignee is assigned wrongly

### [3.75.27] - 2022-09-14
- Bug Fixed: Report > Institution > Wash Report: Changes to the Wash Report
- Bug Fixed: Institution > Students: User is able to create students with the same OpenEMIS ID at the same time as another user

### [3.75.26] - 2022-09-10
- Implemented: Develop a class profile feature
- Bug Fixed: Administration > Security > Roles: 404 error when creating new security user
- Bug Fixed: Administration > Meals: Area education is not filtering the institutions properly
- Bug Fixed: Institutions > Staff > Career > Positions: User should be able to edit staff shift and filter staff attendance by shift 
- Bug Fixed: Institution > Meals: Correction to Meals
- Bug Fixed: Report > Institution > Student Body Masses: Filter for Governorate is not working
- Bug Fixed: Institutions > Staff > Staff1 > Transfer: Getting 404 error when clicking transfer button
- Bug Fixed: Institution > Academic > Classes: Student status does not show correctly
- Bug Fixed: Institutions > Meals > Distribution/Students: Distributed meals should be linked to the number of students who received the meal
- Bug Fixed: Institutions > Academic > Programmes: Allow users to delete because there is no more student enrolled in the grade

### [3.75.25] - 2022-09-02
- Bug Fixed: Institutions > Performance > Assessments > Reports: Getting 404 error when generating
- Bug Fixed: Report > Institution > Positions: Changes to Positions Report
- Bug Fixed: Institution > Academic > Programmes/Shift: Getting network error when downloading
- Bug Fixed: Institutions > Attendance > Students- Data shown under the date column is showing the academic year instead of the date.
- Bug Fixed: Institution > Student > Academic: Assessments are not showing fully
- Bug Fixed: Administration > System Setup > Configurations: Logout Webhook is not working

### [3.75.24] - 2022-08-30
- Bug Fixed: Implement database foreign keys for OpenEMIS Core-Issues raised 2
- Bug Fixed: Directory > Student: Student is showing the wrong institution
- Bug Fixed: Institutions > Students > Transfer: Assignee option is not accurate
- Bug Fixed: Institution > General > Map: Back button should be removed
- Bug Fixed: Institutions > Students > Bulk Transfer: Students are not showing

### [3.75.23] - 2022-08-25
- Bug Fixed: Report > Students > Enrolment Summary: Changes to Enrolment Summary Report
- Bug Fixed: Institutions > Performances > Assessments > Class > Reports : Timeout Gateway error
- Bug Fixed: Report > Institution > Student: Data does not match
- Bug Fixed: Institutions > Students > Student1: Assessment tab keeps loading
- Bug Fixed: Report > Institution/Student/Staff: Report is stuck in progress(PHP 7.4)
- Bug Fixed: Institution > Performance > Report Card: Report card is stuck in progress(PHP 7.4)
- Bug Fixed: Administration > Profile: Report is stuck in progress(PHP 7.4)
- Bug Fixed: Institutions > Academic > Classes: Student is unassigned to class but he or she is still assigned to the class subjects

### [3.75.22] - 2022-08-20
- Bug Fixed: Administration > Scholarships > Details: Changes to Scholarship
- Bug Fixed: Institutions > General > Overview: Excel export is empty
- Bug Fixed: Institutions > General > Contact > People: Unable to export
- Bug Fixed: Administration > Data Management > Copy: User is unable to copy
- Bug Fixed: Administration > Archive > Connection: Getting 404 error when click test
- Bug Fixed: Report > Institution: Area education is not filtering
- Bug Fixed: Report > Institution > Student Body Masses: Data is not showing correctly
- Bug Fixed: Institutions > Statistics > Standard: Staff career does not tally with the staff leaves on the system

### [3.75.21] - 2022-08-09
- Developed: Create a migration script to insert a row in the report queries table to truncate the system errors table every week
- Bug Fixed: Institutions > Staff > Edit > End of Assignment : End date should be mandatory when user wants to end the assignment
- Bug Fixed: Assessment API fixes : Set assessment grading option ID to not mandatory, API to return all results and Update API documentation
- Bug Fixed: Institutions > Staff > Transfer: Staff is not showing under Pending transfer in after approving
- Bug Fixed: Institutions > Performance > Assessments: Unable to load PDF
- Bug Fixed: Administration > Meals: Area level should filter the area education which filters the institution
- Bug Fixed: Institution > Meals > Distribution/Students: No edit permission in permission page
- Bug Fixed: Institutions > Meals > Students: Date should show current and past dates

### [3.75.20] - 2022-08-06
- Bug Fixed: Report > Statistics > Staff Absences: Changes to Report
- Bug Fixed: Institutions > Performance > Report Cards: Report status is showing error
- Bug Fixed: Institutions > Staff > Transfer: Currently assigned to is not showing the current institution
- Bug Fixed: Institution > Infrastructure > Overview: Editing new record is getting 404 error
- Bug Fixed: Institutions > Performance > Report Cards: Report is stuck in progress

### [3.75.19] - 2022-08-04
- Implemented: Allow shift times to overlap
- Bug Fixed: Institutions > Performance > Report Cards: Report is stuck in progress
- Bug Fixed: Administration > Performance > Assessment: User should be able to add education subjects when editing
- Bug Fixed: Administration > Performance > Report Cards: Principal comments set to no but can see Principal tab
- Bug Fixed: Institutions > Performance > Report Cards: Report card is not showing correctly
- Bug Fixed: Institutions > Appointment > Positions: Identity type should show default identity type
- Bug Fixed: Report > Statistics > Student Health: Report generated in Test tab is showing students that are transferred
- Bug Fixed: Institutions > Performance > Assessments: Unable to load PDF
- Bug Fixed: Report > Institution/Staff/Student: Report are stuck in progress

### [3.75.18] - 2022-07-30
- Implemented: D. Update existing Webhooks in OpenEMIS to add all Custom Fields for integration with JoLearn (MoE Operational Plan Activity 1.1.4.b.2)
- Implemented: E. Develop OpenEMIS APIS for JoLearn - Develop teacher subjects API (MoE EMIS Operational Plan Activity 1.1.4b3.2)
- Bug Fixed: Institutions > Performance > Report Card: Student that is transferred should not appear in the list
- Bug Fixed: Reports > Training: Trainers Session Report is not displaying
- Bug Fixed: Institution > Performance > Report Cards: Error status is showing the wrong modified date and time
- Bug Fixed: Update summary table to include temporary tables and current academic periods
- Bug Fixed: Reports > Students > Students: No options when selecting Area Education
- Bug Fixed: Report > Institution > Positions: Add a new Status filter
- Bug Fixed: Report > Training > Needs: National Number should be the identity number which is the default identity
- Bug Fixed: Institutions > Examinations > Results: Results are not showing

### [3.75.17] - 2022-07-22
- Implemented: C. Develop Webhook Token to establish linkage between OpenEMIS and MoE JoLearn (MoE Operational Plan Activity 1.1.4.b.1)
- Implemented: E. Develop OpenEMIS APIS for JoLearn - Develop a feature for logging of all Webhook calls-not just error message (MoE EMIS Operational Plan Activity 1.1.4b3.3)
- Implemented: E. Develop OpenEMIS APIS for JoLearn - Develop assessment grades API (MoE EMIS Operational Plan Activity 1.1.4b3.1)
- Bug Fixed: Reports > Training: Changes to Session Participants
- Bug Fixed: Reports > Training: Changes to Trainers
- Bug Fixed: Administration > Security > Users: Email field is greyed out
- Bug Fixed: Institutions > Performance > Assessments > Export: The system shows results from new institution marks instead of old institution marks
- Bug Fixed: Institution > Performance > Report Cards: Split the current Download/Generate permission into six separate permissions
- Bug Fixed: Institutions > Statistics > Standard: Marks Entered by Staff and Student Absences
- Bug Fixed: Administration > Profile > Institution/Student/Staff: The Report card will be generated in the background
- Bug Fixed: Institutions > Statistics > Standard: Sort report alphabetically from A to Z

### [3.75.16] - 2022-07-15
- Implemented: E. Develop OpenEMIS APIS for JoLearn - Develop assessment grades API (MoE EMIS Operational Plan Activity 1.1.4b3.1)
- Bug Fixed: Institutions > Meals > Students: Date should show current and past dates
- Bug Fixed: Institution > Statistics > Standard: Changes to report
- Bug Fixed: Institution > Students > Academic > Assessments : Marks are displayed from previous institution for transferred students
- Bug Fixed: Reports > Training: Changes to Results
- Bug Fixed: Administration > Security > Roles: Unable to add new roles
- Bug Fixed: Institutions: Add sort icons to the Type and Area columns
- Bug Fixed: Reports > Positions: Add All options under Teaching Filter and only include Active Staff
- Bug Fixed: Institutions > Performance > Report Cards: Grades are showing wrongly when using Generate All
- Bug Fixed: Administrative > System Setup > Field Options: Vaccination Type: Increase the character length from 50 to 100
- Bug Fixed: Review and run queries for migration

### [3.75.15] - 2022-07-07
- Implemented: Update OpenEMIS Core Russian Translation files
- Implemented: Add capacity column to Reports > Institution: Classes
- Bug Fixed: Reports > Staff > Staff Subjects: Changes to standard report
- Bug Fixed: Administration > System Setup > APIs > Securities: Assessment API is missing
- Bug Fixed: Institution > Statistics > Standard and Institution > Appointments > Positions: Changes to report
- Bug Fixed: Institution > General > Contacts: Unable to edit
- Bug Fixed: Guardian > Personal > Report Card: Unable to download report cards
- Bug Fixed: Institutions > Performance > Report Cards: Grades are showing wrongly

### [3.75.14] - 2022-07-01
- Bug Fixed: Administration/Institutions > Performance > Report Card: Update stuck student report card to error status
- Bug Fixed: Institutions > General > Profiles > Institutions : System should allow users to download Excel
- Bug Fixed: Institutions > Advanced Search > Shift Type: Shift type is not searching properly
- Bug Fixed: Institutions > Advanced Search > Area Administrative: Institution page is not showing any institution when searching by filter 'Area Administrative'
- Bug Fixed: Institution > Performance > Report Card > Report card template : Update assessment marks placeholder query to select class rather than institution
- Bug Fixed: Reports > Students > Students: No options when selecting Area Education
- Bug Fixed: Institution > Performance > Report Cards > Comments: Academic period and grade not filtering properly

### [3.75.13] - 2022-06-29
- Bug Fixed: Administration > Security > Roles: All comments should be created and edit permission should allow user to edit permission

### [3.75.12] - 2022-06-27
- Bug Fixed: Administration > Survey > Forms > Statuses: System does not automatically populate the institution surveys table with the news surveys for the new academic period
- Bug Fixed: Administrations > Profiles > Institutions : Report assessment summary in General is not appearing
- Bug Fixed: Institutions > Staff > Staff1 > Career > Subjects: Duplicate subjects are showing
- Bug Fixed: Institutions > Students > Academic: Examinations: Results are not showing
- Bug Fixed: Institution > Students > Subjects: Total Mark: Total marks should tally with Performance>Assessments
- Bug Fixed: Report > Staff > Staff Position Names: Should not show staffs without institutions
- Bug Fixed: Report > Institution: Time completed shows before time started
- Bug Fixed: Institution > Performance > Report Cards > Comments: Homeroom teacher should only see classes that he or she is homeroom teacher of
- Bug Fixed: Administrations > Performances > Report Cards : Modified column does not capture the time
- Bug Fixed: Administration > Performance > Report Cards: Principal comments set to no but can see Principal tab
- Bug Fixed: Institutions > Dashboard: Dashboard items should be translated to Arabic
- Bug Fixed: Institutions > Advanced Search: Multiple education programmes are showing
- Bug Fixed: Institutions > Report Cards > Comments: User is unable to see subjects even though she is subject teacher

### [3.75.11] - 2022-06-14
- Implemented: Reports > Data Quality > Potential Students Duplicates > Add programme and enrollment status columns
- Implemented: Add OpenEMIS ID field to Reports > Staff > Qualifications Report
- Bug Fixed: Institution > Performance > Report Cards > Comments: Teachers are unable to view comments

### [3.75.10] - 2022-06-14
- Bug Fixed: Reports > Institutions > Student Absence Report: Optimise query and create summary table
- Bug Fixed: Report > Institution > Guardians: Changes to the Report
- Bug Fixed: Institution > Academic > Subjects: Duplicate students appearing
- Bug Fixed: JO-UAT : Administrations > Data Management > Transfer : Unable to Transfer data
- Bug Fixed: System should update modified column in report card processes whenever the report card status changed from New to In Progress
- Bug Fixed: Institution > Performance > Report Cards > Comments: Teachers are unable to view comments
- Bug Fixed: Institutions > Performances > Report Cards : Introduce Error Status as (-1)

### [3.75.9] - 2022-06-09
- Bug Fixed: Institutions > Academic > Classes: The number of total students should only count the number of enrolled students
- Bug Fixed: Institution > Report Card > Comments: Changes to Performance-Assessments
- Bug Fixed: API: Add staff page in Institution and updating of school classes for students
- Bug Fixed: Institutions > Statistics > Standard Report > Student Absences by Absence Type : Rename Columns, Absence Reason columns should not be hardcoded
- Bug Fixed: Institution > Students/Staff > General > Attachment: Attachment tab should allow students to see other tabs
- Bug Fixed: Institution > Students > Academic : Extracurricular record is not showing
- Bug Fixed: Institutions > Advanced Search : Changes on Shift filter
- Bug Fixed: Personal > Student > Academic > Competencies: Naming is confusing
- Bug Fixed: Institutions > Performance > Report Cards: Teacher does not match with the report card
- Bug Fixed: Administration > Security > Users: Edit permission is not working for homeroom teacher

### [3.75.8] - 2022-06-01
- Bug Fixed: Institutions > Attendance > Students: Teacher is unable to mark attendance for multigrade classes
- Bug Fixed: Institutions > Performance > Report Cards: All classes dropdown is showing all classes process even when it is only generate all for one class
- Bug Fixed: Personal > Student > Academic: No filter or dropdown button to allow student to view past years assessment
- Bug Fixed: Institutions > General > Overview: Error and notification message appears
- Bug Fixed: Institution > Performance > Competencies: Unable to see competencies as in view mode when editing
- Bug Fixed: Institutions > Report Card > Comments: Total Mark for a subject should be the same value as Institutions > Performance > Assessments > Subject tab > Total Mark column
- Bug Fixed: Report : Events and Procedures are not updating Summary Tables
- Bug Fixed: Administration > Meals: Cannot put the amount higher than 1000
- Bug Fixed: Administration > System Setup > Academic Period: 404 error when deleting academic period

### [3.75.7] - 2022-05-27
- Implemented: Add a Type field to Institution, Staff and Student Attachments
- Bug Fixed: Institutions > Academic > Classes: Unable to assign particular teacher
- Bug Fixed: Report > Institutions > Subjects: Atoll to be included in the report before area and Subjects which there are no assigned students to be removed from the report
- Bug Fixed: Reports > Institution > Special Needs Facilities: Report to include Atoll and Island as well.
- Bug Fixed: Administration > Localisation > Translation : Student Absences by Absence Type
- Bug Fixed: Institution > Performance > Report Cards: Report card is not showing in progress
- Bug Fixed: Institution > Meals > Students: Current week is not showing properly

### [3.75.6] - 2022-05-24
- Bug Fixed: Reports > Students > Students Out of School: Add new columns for contacts
- Bug Fixed: Administration > Security > Roles: Roles that are arranged are not working properly in Appointment >Positions
- Bug Fixed: Personal > Guardians > Academic > Extracurriculars: 404 error
- Bug Fixed: Institution > Meals > Students: The template file showing the all Meals programs even those are not relevant to that school and previous week Saturday is only shown
- Bug Fixed: Administration > Profile > Institution: Update the existing placeholder in Student Performance Summary Tab
- Bug Fixed: Institution > Statistics > Standard: Marks Entered by Staff-Report is blank
- Bug Fixed: Institution: Shift filter is not shown on the Institution page

### [3.75.5] - 2022-05-19
- Implemented: Rename Institution > Statistics > Standard > Staff Positions report to Staff Absences
- Bug Fixed: Institution > Performance > Assessments: Unable to enter marks for Enrolled(Repeated) Students
- Bug Fixed: Reports > Institutions > Student Absence Report/Student Attendance Summary Report: Stuck in progress
- Bug Fixed: Administration > System Setup > System Configuration > Authentication: Google SSO cannot be setup
- Bug Fixed: Institutions > Meals > Students/Distribution: Cost should be able to put decimal place and export in Meal students should show OpenEMIS ID
- Bug Fixed: Institution > Academic > Classes: Report does not show the education grade(column Y, highlighted yellow) of certain staffs
- Bug Fixed: Personal/Institution > Students > Academic > Competency tab : The system does not display the competency periods
- Bug Fixed: Report > Institution > Student Body Masses: Island should be changed to parent of district which is Atoll
- Bug Fixed: Institutions > Academic > Classes: Page is loading very slow
- Bug Fixed: Administration > Scholarship > Application: 404 error occur
- Bug Fixed: Institution > Academic > Classes: Cannot open the classes

### [3.75.4] - 2022-05-11
- Implemented: Add the option for 100 and 200 records in list page view
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 7
- Implemented: Administrations > Profiles > Institutions : Development of additional institution profile placeholders for OpenEMIS+
- Implemented: Develop Staff Subjects report
- Bug Fixed: Institutions > Statistics > Standard: Develop Staff Qualifications Reports for all staff
- Bug Fixed: Report > Institution > Infrastructure/Student Body Masses: Area Name and Region Name should show the actual area name and region name
- Bug Fixed: Institutions > Students/Staff: 404 error when navigating Institutions > Students/Staff and Directory
- Bug Fixed: Institutions > Meals > Students/Distribution: Changes to Meals
- Bug Fixed: Administration > Performance > Competencies: Competency item is not showing even though it has been added to the competency Template
- Bug Fixed: Administration > Profile > Institution: Missing placeholders and renaming of table
- Bug Fixed: Personal > Academic > Competencies: User is unable to see data of results shown under Personal > Academic > Competencies
- Bug Fixed: Personal > Students > Academic > Extracurriculars: There is no filter or dropdown to view past academic periods extracurriculars
- Bug Fixed: Personal > Student > Academic > Absences: Unable to view records
- Bug Fixed: Directory > Import: Issues downloading data after importing student ID via Directory
- Bug Fixed: Institutions > Meals > Students/Distribution: Changes to Meals(Point 6)
- Bug Fixed: Institution > Statistics > Standard > Student Health: Report should not include withdrawn students

### [3.75.3] - 2022-04-29
- Implemented: Allow users to manually add cases in the Cases feature
- Implemented: Develop a Grade filter for Institution > Statistics > Custom reports
- Implemented: Develop a new report : Institutions > Statistics > Standard Report : Marks Entered by Staff
- Implemented: Develop a new report : Institutions > Statistics > Standard Report : Student Absences
- Bug Fixed: Institutions > Students > Student1 > Withdraw: When they use the Arabic interface to withdraw, the status for the withdraw student will still be enrolled.
- Bug Fixed: Institution > Academic > Classes > Export: Subject teacher is to be included in the report generated
- Bug Fixed: Institutions > Infrastructure > Overview: Area should change to Size

### [3.75.2] - 2022-04-22
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 3
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 9
- Implemented: Develop a new report : Institutions > Statistics > Standard Report : Student Absences by Type
- Bug Fixed: Institutions > Add: Administrative District field should be mandatory
- Bug Fixed: Administrations > Profiles > Institutions : Create placeholders for custom fields, assessments and class area
- Bug Fixed: Administrations > System Setup > System Configuration > System : Setting up time zone
- Bug Fixed: Institution > Dashboard: Data on the Dashboard does not tally with the one in the Attendance
- Bug Fixed: Institution > Students: Issue with the Dashboard data in the student module
- Bug Fixed: Institution > Academic > Classes: Institution 170130 and 170131 are getting 404 error
- Bug Fixed: Add the Profiles feature to Institutions module(Student)
- Bug Fixed: Institutions > Overview: Latitude and Longitude in edit institution should be hidden or read-only
- Bug Fixed: Reports > Students : Develop Student Health Report > Health
- Bug Fixed: Reports > Staff : Develop Detailed Staff Data Report Filters : Area Level, Area Education , Institutions
- Bug Fixed: Institutions > Profiles > Institutions/Staff/Students: Allow user to view PDF without downloading PDF file
- Bug Fixed: Institutions > Survey > Forms: User is unable to edit and limit needs to be increase
- Bug Fixed: Institutions > Performance > Assessments: Unable to import assessment mark even when it is within limit
- Bug Fixed: Personal > General > Comments: Menu on the left are collapsed instead of expanding

### [3.75.1] - 2022-04-14
- Implemented: Add Export button function - Institutions > Finances > Income
- Bug Fixed: Staff > Career > Subjects : Implement filter and sort
- Bug Fixed: Institutions > Performance > Report Cards : Subject name to be reflected instead of Education Subjects name
- Bug Fixed: Personal > General: Demographics and Comments cannot be added and Nationalities cannot be edited
- Bug Fixed: Reports > Institution/Staff/Student: Large reports get stuck in progress
- Bug Fixed: Institutions > Students: MEMIS stops loading
- Bug Fixed: Administration > Profile > Institution: Updates table column Comment on this institution report cards table
- Bug Fixed: Dashboard: Workbench is not working where there are no pending task shown even when they have pending task.
- Bug Fixed: Add the Profiles feature to Institutions module(Institutions)
- Bug Fixed: Add the Profiles feature to Institutions module(Staff)
- Bug Fixed: Staff Payslips API not working

### [3.75.0] - 2022-04-07
- Implemented: Add Export button function - Institutions > Infrastructures > Projects
- Implemented: Add Export button function - Institutions > Transport > Trips
- Implemented: Add the Profiles feature to Institutions module
- Implemented: Develop a new report: Reports > Performance > Assessment Missing Mark Entry
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 4
- Bug Fixed: Personal > Staff > Training > Achievements : Add Achievements page in Personal module
- Bug Fixed: Administration > Security > Users: Unable to load users
- Bug Fixed: Report > Institution: Student Attendance Report is stuck in progress
- Bug Fixed: Administrations > Profiles > Institutions : Rows are duplicated
- Bug Fixed: Institutions > Statistics > Standard: Develop Staff Positions for all staff
- Bug Fixed: Administrations > Meals : Issues in Add/View/Edit pages
- Bug Fixed: Institutions > Meals : Issues in Meal pages
- Bug Fixed: Institution > Statistics > Standard: Report that is run in Avory Primary School should not be seen in Khundo or other institutions
- Bug Fixed: Institution > Overview: System will set the students' statuses to withdraw, not only in the current academic period but in all academic periods
- Bug Fixed: Institutions > Academic > Classes/Subjects: Add export to include student list
- Bug Fixed: Institution > Staffs: Issue of not being able to take certain dates when doing the End of Assignment of staff
- Bug Fixed: Institutions > Performance > Assessments: Unable to import assessment mark even when it is within limit
- Bug Fixed: Institution > Students/Staff: 404 error when searching students and clicking on institution get 404 error
- Bug Fixed: Administration > Security > Users: 404 error when accessing

### [3.74.5] - 2022-03-25
- Implemented: Add Export button function - Institutions > Meals > Distributions
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 6
- Bug Fixed: Institution > Students: User is unable to search students through identity number
- Bug Fixed: Reports -> Institutions -> Students: the student totals are different from the student total in Institutions -> Students for all institutions when a specific programme is selected
- Bug Fixed: Jordan UAT: Reports > Institution > Positions
- Bug Fixed: Administration > Performance > Competencies: Unable to import
- Bug Fixed: Personal > Staff > Careers : Assignee field is not populated though Institution > Staff > Career is populating
- Bug Fixed: Report > Students > Student Enrolment summary: Enrolment summary report is showing the wrong number
- Bug Fixed: Institution > Academic > Classes: Students' names do not have the ID number included
- Bug Fixed: Institutions > Add: Coordinates fields should be available and mandatory when creating an Institution
- Bug Fixed: Administration > Localisation > Translation: Some words are missing Arabic translations
- Bug Fixed: Institutions > Infrastructure > Overview: Duplicated entries in Rooms and custom fields should show correctly
- Bug Fixed: Institution > Students: User is unable to delete students

### [3.74.4] - 2022-03-16
- Implemented: Add Export button function - Institutions > Behaviour > Staff
- Bug Fixed: Institutions > General > Shift: Edit Institution 404 Forbidden: Page Not Found
- Bug Fixed: Institution > Dashboard: Institution completeness is not showing correctly

### [3.74.3] - 2022-03-14
- Implemented: Add Export button function - Institutions > Infrastructures > Assets
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 1
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 5
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 8
- Bug Fixed: Institutions > Statistics > Standard: Develop Staff Special needs data for all staff.
- Bug Fixed: Institutions > Performance > Assessments: User should not be able to import if the assessment period is over
- Bug Fixed: Jordan UAT: Reports > Institution > Classes
- Bug Fixed: Institutions > Performance > Assessments: Enrolled students should show only in Reference Tab
- Bug Fixed: Report > Institution: Changes to the report

### [3.74.2] - 2022-03-07
- Implemented: Add Export button function - Institutions > Behaviour > Students
- Implemented: Add Export button function - Institutions > Finances > Bank Accounts
- Implemented: Develop an SQL migration file to automatically create / update data dictionary CSV file
- Implemented: Improvement of the student record export function in school
- Implemented: Development of additional reports indicators and dashboards required by the Professional Development Department 2
- Bug Fixed: API /restful/v2/Assessment-AssessmentItems.json is not working
- Bug Fixed: Institutions > Attendance > Students- Inconsistencies between the attendance marked per day and the attendance selected for All Days
- Bug Fixed: Create migration script for report student assessment summary
- Bug Fixed: Administrations > System Setup > System Configuration > Webhooks: Webhook get method is working however Webhook post method is not working.
- Bug Fixed: Institutions > Infrastructure > Overview: Custom fields are inaccurate
- Bug Fixed: Reports > Survey : Some surveys are not showing up in report
- Bug Fixed: Institution > Staff: 404 error when trying to Edit the Staff profile
- Bug Fixed: Report > Institution: Student Attendance Report is stuck in progress

### [3.74.1] - 2022-02-25
- Implemented: Develop an API for Security Group Users
- Bug Fixed: Administration > Meals : Change fields to multi select
- Bug Fixed: Report > Survey: Open surveys are not included
- Bug Fixed: Directory > Guardian: 404 error in BS environments when trying to access the guardians' page from Directory
- Bug Fixed: Institutions > Performance > Assessments > Report: Ungrouped subjects has wrong total marks

### [3.74.0] - 2022-02-23
- Implemented: Reports > Institutions > Positions : To add Staff Name, OpenEMIS ID, Default Identity Type, Identity Number
- Implemented: Reports > Institutions > Classes : To add an Education Grade Filter
- Implemented: Reports > Institutions > Students : To Add Education Level Filter before Education Programme Filter
- Bug Fixed: Institutions > Academic > Subjects: Programme with one subject selected are showing multiple subjects when class is created
- Bug Fixed: Institution > Students: Birth Certificate value should be empty if student does have any Birth Certificate Identity type
- Bug Fixed: Institution > Statistics > Standard > Student Health: Develop Student Health report
- Bug Fixed: Institutions > Performance > Assessments: Able to import higher marks than max marks
- Bug Fixed: Reports > Institutions > Staff : Rename Header to default identity type and only display education grades from selected academic period
- Bug Fixed: Institutions > Academic > Associations : Default filter should be from current academic Period
- Bug Fixed: Institutions > Students > Transfer : If student is Graduated and Transferred out, system will change status to Promoted
- Bug Fixed: Institutions > Statistics > Standard: Training > Needs, Applications, Results, and Courses for all staff
- Bug Fixed: Institutions > Attendance > Staff: Unable to reset Staff Attendance back to default 0:00
- Bug Fixed: Institution > Students: 404 error when undo promotion for Grade 6 students in 112616
- Bug Fixed: Administration > Training > Results: 404 Error when there are more than one Result Type for one course
- Bug Fixed: Institutions > Performance > Assessments: Marks are not grouped correctly
- Bug Fixed: Institutions > General > Shift: Owner field should disappear when this institution field is selected
- Bug Fixed: Institution > Students: Unable to approve in workflow

### [3.73.12] - 2022-02-15
- Bug Fixed: Institution > Statistics > Standard > Student Special Needs: Develop Student Special Needs report
- Bug Fixed: Institution > Staff > Add: Created positions are not available when assigning the staff
- Bug Fixed: Institutions > Staff > Staff1 > Career > Staff Leave: Unable to create leave even when attendance is deleted
- Bug Fixed: Institutions > Staff > Add External Staff : System shows validation message on Shifts field when adding External Staff

### [3.73.11] - 2022-02-11
- Bug Fixed: Institution > Students: Students that were previously enrolled in a grade cannot be enrolled to the same grade.
- Bug Fixed: Attendance > Students > Export: 404 error when exporting for all days
- Bug Fixed: Institution/Directory > Staff/Student: 404 Error
- Bug Fixed: Institutions > Students > Repeat feature : System assigns students to the previous year's education grade ID

### [3.73.10] - 2022-02-11
- Bug Fixed: Institution > Academic > Subjects: Negative numbers are showing up under student numbers
- Bug Fixed: Institutions > Statistics > Standard : Develop Student Overview report
- Bug Fixed: Institutions: 404 error when deleting an institution
- Bug Fixed: Institutions > Performance > Assessments : System does not save new mark when user updates the mark
- Bug Fixed: Institutions > Students/Staff > Nationalities tab : Deleting a Preferred nationality should not show a [Message not found] error

### [3.73.9] - 2022-02-09
- Bug Fixed: Institutions > Student: Withdraw or Transfer gets 404 error
- Bug Fixed: Institutions > Staff > Add Staff : There are no validation message when user submits Add staff without selecting values in mandatory fields
- Bug Fixed: Institutions > Students > Export : Classes are not showing for some students
- Bug Fixed: Institutions > Performances > Assessments : Assessment marks should not be editable if he is no longer in the same class

### [3.73.8] - 2022-02-05
- Implemented: Reports > Institutions > Institutions With No Staff : Add institution status column in the report
- Bug Fixed: Institutions > Infrastructure > Overview: Custom fields are inaccurate and results are duplicated
- Bug Fixed: Institutions > Students: Enrolled(Repeated) logic change
- Bug Fixed: Institutions > Students > Bulk Transfer: Programme is still reflected even though it is invisible
- Bug Fixed: Institution > Performance > Assessments: Marks are not saved and only first Assessment Period marks can be displayed from the interface
- Bug Fixed: Institutions > Students: The report does not show the classes for some students even though they are assigned to classes

### [3.73.7] - 2022-01-31
- Bug Fixed: Directory > General > Identities: 404 Error when viewing and editing identities
- Bug Fixed: Personal > Student > Absences/Behaviours/Outcome/Extracurricular/Textbooks/Risks tab: 404 error when accessing

### [3.73.6] - 2022-01-27
- Bug Fixed: Institutions > Report Cards > Comments: Homeroom Teachers are able to comment as Homeroom Teachers under other persons Homeroom classes
- Bug Fixed: Directory > Import: Getting 404 Error
- Bug Fixed: Institutions > Students > Export: Issues with export
- Bug Fixed: Institution > Students > Add: Adds error message when not adding start date

### [3.73.5] - 2022-01-21
- Bug Fixed: Institutions > Staff > Career > Attendances: Able to record staff time-in and time-out even if there is staff leave on the specified dates
- Bug Fixed: Institutions > Students > Transfer: Validation for next education grade not to show not visible programmes and grades in education structure
- Bug Fixed: Institutions > Students > Promote/Repeat: Individual promotion and group promotion is not working
- Bug Fixed: Institutions > Performance > Assessments: Students of duplicate same subject are not appearing according to Academic > Subjects
- Bug Fixed: Institutions > Staff > Add Staff : Start Date picker should not be restricted

### [3.73.4] - 2022-01-19
- Implemented: Add Export button function - Institutions > Examinations > Students
- Implemented: Add Export button function - Institutions > Committees
- Bug Fixed: Institution > Student/Staff: Identity in External Search is not saved after staff/student is added
- Bug Fixed: Institution > Statistics > View page : System shows 404 error page
- Bug Fixed: Updating security group users table for student transactions
- Bug Fixed: Personal > Staff > Careers : Edit and add button page should be the same as Institution > Staff
- Bug Fixed: Institutions > Students > Export: Issues with export

### [3.73.3] - 2022-01-14
- Implemented: Add Export button function - Institutions > Finances > Institution Fees
- Implemented: Add Export button function - Institutions > Transport > Providers
- Bug Fixed: Institution > Attendance > Staff : System still allows user to set time in/out when school is closed
- Bug Fixed: Reports > Institution > WASH Reports : System does not validate when there are mandatory fields
- Bug Fixed: Improvement of School Shift functions-Edit function for School Shift(Owner-Other Institution)
- Bug Fixed: Institutions > General > Calendar: Unable to add calendar
- Bug Fixed: Personal > Staff > Careers : System should allow user to Edit, Add and Delete Leave
- Bug Fixed: Report > Custom: institution ID filter is not populating
- Bug Fixed: Reports > Student: Enrollment summary support is not showing for all institutions
- Bug Fixed: Institutions > Undo: Students are not showing out in the withdrawn list
- Bug Fixed: Administration > System Setup > Localisation > Translation: Words not reflected and existed
- Bug Fixed: Personal > Guardians : Remove Guardians sub-menu under Personal Menu
- Bug Fixed: Institutions > Report Cards > Comments: Overall average in report card > comment which is showing 0 even though there is data and overall average/total marks does not tally
- Bug Fixed: Institutions: No record found in Institution

### [3.73.2] - 2022-01-12
- Bug Fixed: Institutions > Academic > Classes: Students that are assigned to a different grade(Primary 1 to Primary 2) will get a change in grade

### [3.73.1] - 2022-01-12
- Bug Fixed: Institutions > Performance > Assessments: Assessments are showing empty when the student's status is not enrolled status
- Bug Fixed: Institutions > Performance > Assessments: Export should show only enrolled student and individual school filter should show same grades as all institution filter

### [3.73.0] - 2022-01-07
- Implemented: Add Export button function - Institutions > Visits (include all tabs)
- Bug Fixed: Institution > Students: Enrolled(Repeated) students are not able to be found in classes and there are duplicate students
- Bug Fixed: Institution > Performance > Report Cards: Subject Teachers Names are not reflected on the Report Card for some users
- Bug Fixed: Development of Institution Profile placeholder: Contains Non-Teaching Staff placeholder in Extra Details tab
- Bug Fixed: Institution > Overview: Institution Overview Page should contain custom fields
- Bug Fixed: Institution > Infrastructure > Utilities: Report should include all the utilities(Electricity, Internet and Telephone)
- Bug Fixed: Institutions > Performance > Outcomes: Homeroom teacher is unable to see UKG Kindness even though he is the homeroom teacher
- Bug Fixed: Institutions > Academic > Classes: Changes to export button where student information are removed
- Bug Fixed: Institutions > Academic > Subject: Changes to export button where teacher information is removed
- Bug Fixed: Institutions > Staff > Overview > Export: Extra custom fields are showing even though one of them is removed

### [3.72.5] - 2021-12-30
- Bug Fixed: Institutions: Move "Shifts" out from "Academic" and place it under "General"
- Bug Fixed: Institution > Performance > Outcome: Students that are transferred are showing in Performance > Outcome > Students
- Bug Fixed: Institutions > Performance > Assessments: Subject teachers can view their classes twice from Performance > Assessment
- Bug Fixed: Administration > Security > Roles > Permissions > Administration: No permission for Administration > Meals
- Bug Fixed: Institution > Appointment > Duties: Report should include institution name
- Bug Fixed: Institutions > Performance > Assessments: Able to import higher than max marks
- Bug Fixed: Institutions > Students: Enrolled (Repeater) status is not displayed in the Export Report

### [3.72.4] - 2021-12-29
- Bug Fixed: Institutions > Performance > Assessments : Assessment Marks Display

### [3.72.3] - 2021-12-22
- Implemented: Develop Attendance > Student > No Scheduled Class function
- Implemented: Development of Institution Profile placeholder
- Implemented: Create a batch / background process to generate reports
- Bug Fixed: Institutions > Committee : Permissions are enabled but user is unable to view in menu
- Bug Fixed: Personal > Students > Academic > Extracurriculars: Extracurriculars tab is missing

### [3.72.2] - 2021-12-21
- Bug Fixed: Institution > Performance > Report Cards: The Report Card Reflects Subjects that the Student is not Assigned to
- Bug Fixed: Institutions > Students > Student1 > Academic > Extracurriculars: View and edit showing the oldest record instead of the current one
- Bug Fixed: Institutions > Attendances > Students : Student is no longer enrolled in school however he is showing up in this page

### [3.72.1] - 2021-12-16
- Implemented: Add Export button function - Institutions > Risks
- Implemented: Add Export button function - Institutions > Examinations > Results
- Implemented: Add "Area Level", "From Date" and "To Date" fields and "All Institutions" option to Reports > Workflows > Institution > Student Transfers > Sending / Receiving
- Implemented: Develop institution statistics feature
- Bug Fixed: Administration > System Setup > System Configuration > Webhooks: Add Role Names column from security roles table to Student/Staff Create and Update Webhooks
- Bug Fixed: Institutions > Student > Academic > Absences Tab : Absence record is not showing
- Bug Fixed: Institutions > Academic > Subjects- Unable to add same subject with a different name
- Bug Fixed: Institutions > Staff: Able to repeatedly add same position of same shift
- Bug Fixed: Institutions > Attendance > Students-attendance for withdrawn students is allowed to be added
- Bug Fixed: Institution > Performance > Assessments: Total Marks is showing the total marks for both class(Student1 is moved from Class 1A to Class 1B)
- Bug Fixed: Institution > Performance > Assessments: Export(button) report is showing total marks and marks for previous class(Student 1 is moved from Class 1A to Class 1B)

### [3.72.0] - 2021-12-10
- Implemented: Institutions > Staff > Career > Positions tab: To add Shift column on the list page
- Bug Fixed: Institutions > Transport>Buses: 404 Error
- Bug Fixed: Administration > Security > Roles > Permissions > Institutions: Meal component not available in Institution
- Bug Fixed: Institutions > Students > Student1 > Academic > Extracurriculars: Unable to save record when added

### [3.71.4] - 2021-12-08
- Bug Fixed: Institutions > Dashboard: Modifying or adding absence, it is not reflected on the dashboard
- Bug Fixed: Personal > Account: Account permission should allow user to edit username
- Bug Fixed: Institutions > Academic > Subjects-User remains on the same page after adding new subjects.
- Bug Fixed: Special Needs : Set Default Academic Period filter to All Academic Periods
- Bug Fixed: Institutions > Students > Export : Students should not be appearing more then once in report

### [3.71.3] - 2021-12-03
- Bug Fixed: Institutions > Staff > Staff1 > Career > Staff Leave: Unable to create leave even when attendance is deleted
- Bug Fixed: Institutions > Staff > Staff1 > Career > Subjects: Discrepancies in the number of students displayed in the Academic > Subjects and Staff > Career > Subjects pages
- Bug Fixed: Administrations > Profiles > Students : Incorrect message upon hover
- Bug Fixed: Institutions > Attendances > Students : System does not fully populate the list of subjects
- Bug Fixed: Institutions > Performance > Report Cards : Unable to generate report cards
- Bug Fixed: Institutions > Students > Transfer : Next grade should only show one grade and not all grades
- Bug Fixed: Institutions > Students > Undo : System does not display list of students that are not assigned to any class
- Bug Fixed: Institution > Infrastructure > Export : System returns 404 error
- Bug Fixed: Reports > Student: Enrollment summary support is not showing correct record of students
- Bug Fixed: Institutions > Staff > Staff1 > Finance: Unable to add payslips
- Bug Fixed: Institutions > Report Cards > Comments: Total Mark and the Overall Average are not showing

### [3.71.2] - 2021-11-26
- Implemented: Add Export button function - Institutions > Infrastructures > Needs
- Bug Fixed: Institutions > Performance > Assessments: Unable to import assessment item result
- Bug Fixed: Institutions > Staff > Staff1 > Career > Subjects: Start date is changed when students are added or removed from subjects
- Bug Fixed: Administration > Meals: Active Institutions should be displayed and Institution should be filtered by the area education
- Bug Fixed: Institutions > Students > Transfer: Education grade is repeated and next education grade is showing all grades
- Bug Fixed: Institution > Overview: Institution Overview Page should contain export information for Map, Contacts and Shifts
- Bug Fixed: Institution > Staff: Report does not include custom fields and contact
- Bug Fixed: Institution > Infrastructure > Wash: Report should include all Wash modules and include institution name, code and field directorate name
- Bug Fixed: Add Export button function - Institutions > Students > Student1- Remove External Reference
- Bug Fixed: Institutions > Infrastructure > Overview: Execute Permission not working for Export
- Bug Fixed: Administrations > Training > Results : Duplicate result types
- Bug Fixed: Institutions > Performance > Assessments: Only System admin can see the classes

### [3.71.1] - 2021-11-18
- Implemented: Add Export button function - Institutions > Students > Student1 (include grades classes assessment item results and absences)
- Implemented: Implement placeholder in assessment report template for area administrative name
- Bug Fixed: Administration > Security > Roles: Permission for student transition is missing under Directory Tab
- Bug Fixed: Institutions > Academic > Subjects: Subjects with duplicated names can be added
- Bug Fixed: Administrations > Training > Results : System should display the Result types
- Bug Fixed: Institutions > Staff > Training > Results: 404 Error is given when trying to access Institutions -> Staff -> Training -> Results.
- Bug Fixed: Staff > Home Page: User Completeness is not reflecting correctly
- Bug Fixed: Institutions > Students: Students that are repeated should show repeated not promoted
- Bug Fixed: Report > Institutions > Students > Export : Custom fields (dropdown/checkboxes) results are not showing in export file
- Bug Fixed: Institutions > Performance > Assessments > Results : To provide queries for subject teachers and principal when accessing assessment > results page

### [3.71.0] - 2021-11-13
- Implemented: Improvement of the "Undo" operations linked to the basic student workflow procedures
- Implemented: Add Export button function - Institutions > General > Calendar
- Implemented: Update Export button function - Institutions > Staff (include custom fields phone number identity types)
- Bug Fixed: Institutions > Infrastructure > Overview: Add the available custom fields to the report
- Bug Fixed: Administration > Meals: When adding a programme, add fields for the beneficiary Field Directorates and the beneficiary institutions.
- Bug Fixed: Institution > Meals > Students: Ask the user to choose if the meal is received or not
- Bug Fixed: Institutions > Students > Export : Custom fields (dropdown/checkboxes) results are not showing in export file
- Bug Fixed: Report > Institution > Infrastructure: Custom fields not showing properly
- Bug Fixed: Institutions/ Directory > User 1 > Identities : Clicking Add Identities will return a 404 error
- Bug Fixed: Institution/Directory > User 1 > Nationalities: Getting 404 Error

### [3.70.5] - 2021-11-05
- Implemented: Add Export button function - Institutions > Students > Student1 > Special Needs (include all tabs)
- Implemented: Add Export button function - Institutions > Staff > Staff1 > Training (include all tabs)
- Implemented: Add Export button function - Institutions > Infrastructures > WASH > Sanitation
- Implemented: Add Export button function - Institutions > Infrastructures > WASH > Waste
- Implemented: Add Export button function - Institutions > Infrastructures > WASH > Sewage
- Implemented: Add Export button function - Institutions > Cases
- Bug Fixed: Institutions > Academic > Subjects/Classes: Exported records are showing incorrectly when student is transferred from School A to School B and back to School A
- Bug Fixed: Institutions > Students > Import: 404 error when trying to download the Student Import template.
- Bug Fixed: Institutions > Students > Transfer: Wrong academic period when promoted and not visible in Bulk Transfer
- Bug Fixed: Institutions > Staff > Pending Change in Assignment : Query is taking too long to process - To optimize query
- Bug Fixed: Administration > System Setup > System Configuration > Coordinates: Changes limits of latitude and longitude
- Bug Fixed: Directory > Staff > Careers: Career is missing for Staffs with Guardian role
- Bug Fixed: Reports > Maps: Inactive Institutions should not be show

### [3.70.4] - 2021-10-30
- Implemented: Update Export button function - Institutions > Academic > Subjects (include grade class subject teacher room and number of students by gender)
- Implemented: Add Export button function - Institutions > Staff > Staff1 > Special Needs (include all tabs)
- Bug Fixed: Administration > Profiles > Institutions: Placeholders are not working across all environments
- Bug Fixed: Institutions > General > Calendar: 404 Error
- Bug Fixed: Institutions > Students > Student1 > Promotion/Repeat: Grades that are both above and lower appears for Promotion/Repeat
- Bug Fixed: Institutions > Performance > Assessments : Allow user to generate report by Student status
- Bug Fixed: Institutions > Students > Undo : Education Grades should be filtered by the Academic Period selected above

### [3.70.3] - 2021-10-22
- Bug Fixed: Institution > Student > Add: There is no validation if a new student added has the same Identity Number as an existing student
- Bug Fixed: Institutions > Students > Export : Issues with Student export file

### [3.70.2] - 2021-10-15
- Implemented: Improvement of School Shift functions
- Implemented: Update Export button function - Institutions > Students (include custom fields phone number identity types and name of the guardian)
- Implemented: Add Export button function - Institutions > Students > Student1 > Health (include all tabs)
- Implemented: Add Export button function - Institutions > Transport > Buses
- Implemented: Copy data from one academic period to another
- Bug Fixed: Institutions > Performance > Outcomes: Outcome template is empty even when template is created in the Administration > Performance > Outcomes > Templates and is linked correctly in the Institutions > Performance > Outcomes
- Bug Fixed: Report > Institutions > Subject: Grade column is missing and Remove Subjects that are not linked to Classes
- Bug Fixed: Reports > Institution > Student Body Masses: Academic Period filter is not functioning
- Bug Fixed: Report > Institution > Subjects: Subjects should filter according to the Institutions that are selected under Institution
- Bug Fixed: Institution > Academic > Classes: Staffs are assigned to subjects even though class is already deleted
- Bug Fixed: Personal > General: Edit Permission working only for Account tab and add permission not working except for Contact
- Bug Fixed: Students > Academic > Programmes > Transition: Student can transition to a Education Grade that does not exist in current institution
- Bug Fixed: Institutions > Advanced Search > Shift Type: Shift type is empty even though there is data in the database
- Bug Fixed: Institutions > Students: System shows more than one row for students who has more than one identity number

### [3.70.1] - 2021-10-08
- Implemented: OpenEMIS Core: Webhook Education Structure System - Create
- Implemented: OpenEMIS Core: Webhook Academic Period - Delete
- Implemented: OpenEMIS Core: Webhook Role - Update
- Implemented: Add Export button function - Institutions > Staff > Staff1 (include classes subjects absences)
- Implemented: Change text in the Updates function
- Implemented: Add Session Start Date, Session End Date and Credit Hours to Professional Development Results List Page
- Bug Fixed: Administrations > Profiles > Students : System should display student's latest record based on the filter selected
- Bug Fixed: Institutions > Performance > Report Cards: Reports are stuck in Progress
- Bug Fixed: Administration > Profiles > Institutions: Adding of new Placeholders
- Bug Fixed: Directory > Student: Error when viewing user who is both guardian and student
- Bug Fixed: Reports > Institution > Infrastructure: Infrastructure Level filter does not have an "All" option" and Academic Period filter is not functioning
- Bug Fixed: Personal > Student > Academic > Absences: 404 Error
- Bug Fixed: Institution > Attendance > Students:404 error when trying to access the Archive page for Attendance

### [3.70.0] - 2021-10-01
- Implemented: OpenEMIS Core: Webhook Role - Create
- Implemented: OpenEMIS Core: Webhook Role - Delete
- Implemented: Update Export button function - Institutions > Academic > Classes (include homeroom teacher and number of students per classes by gender)
- Implemented: Add Export button function - Institutions > Infrastructures > WASH > Water
- Bug Fixed: Institution > Academic > Students/Staff: Student or Staff Search 404 Error
- Bug Fixed: Institutions > Students > Attendance: Imported Student Attendance does not reflect Actual Absence Type
- Bug Fixed: Reports > Textbooks/Survey/Rubric/Workflow: Add Academic Period, Area Level, Area Name and Institution Name filters to all reports
- Bug Fixed: Reports- Institutions: Not able to view Reports data
- Bug Fixed: Administration > Profile > Student: institutions which are currently inactive in MEMIS are shown in the Institution filter
- Bug Fixed: Reports: Reports that are in progress should be able to be deleted
- Bug Fixed: Report > Institution: No data generated when Area Level and Area Education not selected and There is no link between the Area Level and Area Education and the Institution filters.

### [3.69.4] - 2021-09-23
- Implemented: OpenEMIS Core: Webhook Education Structure System - Delete
- Bug Fixed: Administrations > Security > Roles > Permission: To grant access for Import Extracurricular to users
- Bug Fixed: Institutions > Report Cards > Comments: Earliest Assignment End Date get pushed
- Bug Fixed: Administration > Profiles > Students: Add Area Level Filter before Area Filter
- Bug Fixed: Institution > Academic > Classes: Students' names do not have the ID number included
- Bug Fixed: Institution > Students > Student1 > Academic > Assessment: Assessment Marks are missing

### [3.69.3] - 2021-09-21
- Implemented: Develop a function to import Outcomes
- Bug Fixed: System allows user to view JSON when access is not granted in API Module
- Bug Fixed: Administrations > Workflow > Rules > Student Unmarked Attendances : Many users get generic emails from unmarked classes rule
- Bug Fixed: Institution > Staff > Transfer: Cannot transfer the staff from one Institution to another
- Bug Fixed: Guardians Module : Ability to configure permissions for Guardians to view Students information
- Bug Fixed: Institution > Performance > Outcome: Number of male and female students showing wrongly when there is multigrade class of two classes
- Bug Fixed: Institutions > Staff > Staff1 > Health(Insurance)-404 Error when adding insurance
- Bug Fixed: Institutions > Students: Graduated student who are not assigned to any class will not be linked to the selected class for the next academic period
- Bug Fixed: Administration > Security > Roles: Personal Tab(Professional)-Qualifications, Awards, Extracurricular, Memberships, Licenses, Import Staff Qualifications
- Bug Fixed: Directory > Student1 > Academic > Absences: User with Absence Cases role is unable to view the student absences and absences in Directory raised to him or her
- Bug Fixed: Personal > Students > Academic > Assessment: Assessment Marks are missing
- Bug Fixed: CLONE - Optimise the migration script created in POCOR-5947 and Writing an SQL statement to count the records
- Bug Fixed: Institutions > Students: Promoted and repeated student who are not assigned to any class will not be linked to the selected class for the next academic period
- Bug Fixed: Institutions > Academic > Programmes: 404 Error when deleting a programme
- Bug Fixed: Personal: 404 Error when added as a Guardian going to Personal/General/Account or History Tab and Training/Training Results
- Bug Fixed: Institutions > Performance > Report Cards: Reports are stuck in Progress and OpenEMIS number is not displayed when we are trying to generate the report card from this module

### [3.69.2] - 2021-09-10
- Implemented: Add Export button function - Institutions > Academic > Programs (include number of grades and classes)
- Implemented: Add Export button function - Institutions > Staff > Staff1 > Professional > Qualifications
- Implemented: Add Export button function - Institutions > Appointments > Duties
- Implemented: Add default identity number to the student and staff list pages in institution and directory
- Bug Fixed: Students > Academic > Classes, Subjects, Absences, Outcomes, Report Cards, Risks: Receive 404 error when logging in from a Absence role and ESQID profile
- Bug Fixed: Administration > System Setup > System Configuration > Webhooks: Education level ID and education cycle ID point to the same column for Cycle Create/Update webhooks
- Bug Fixed: Administrations > Profiles > Templates : Remove the validation for Generate Start and End date against Academic Period
- Bug Fixed: Institutions > Students > General: Individual Promotion/Repeat cannot promote Students
- Bug Fixed: Reports > Students: Add Academic Period, Area Level, Area Name and Institution Name filters to all reports
- Bug Fixed: Reports > Staff: Add Academic Period, Area Level, Area Name and Institution Name filters to all reports
- Bug Fixed: Migration Script : Update Migration Script 20190919164802_POCOR5009.php with latest SQL QUERY
- Bug Fixed: Administration > Survey > Forms: Unable to set default value for Drop down
- Bug Fixed: Institutions > Students: Imported Student assigned to wrong Grade and cannot assign to class
- Bug Fixed: Institutions > Staff > Staff1 > Health(Body Mass/Insurance)-Insurance tab not active and additional file type and file content for Body Mass and Insurance

### [3.69.1] - 2021-09-03
- Implemented: Add Export button function - Institutions > Academic > Shifts
- Implemented: Add Export button function - Institutions > Staff > Staff1 > Health (include all tabs)
- Implemented: Add Export button function - Institutions > Infrastructures > Utilities > Electricity
- Implemented: Develop a function view and clear the student report card queue
- Bug Fixed: Administration > Security > Groups: 404 error when adding an user group
- Bug Fixed: Institutions > Cases: User with Absence Cases role is unable to view the student absences and absences raised to him or her
- Bug Fixed: Institutions > Students > Health: Attachment field was not added to the Body Mass and Insurance tabs
- Bug Fixed: Administration > Training > Sessions/Results: Filter records by FDs and training dates
- Bug Fixed: Report > Institution: Add Academic Period, Area Level, Area Name and Institution Name filters to all reports

### [3.69.0] - 2021-08-26
- Implemented: OpenEMIS Core: Webhook Education Area - Update
- Implemented: Add Export button function - Institutions > Infrastructures > Utilities > Internet
- Bug Fixed: Institutions > Students: No Classes Available for Graduation in the new year

### [3.68.2] - 2021-08-20
- Implemented: Improvement of the Professional Development Training Module interface
- Implemented: Development of School Report Cards
- Bug Fixed: Reports > Institution > Infrastructure > View: Data is not reflecting correctly on the view page
- Bug Fixed: Institution > Performance > Outcome > Export: Export file is empty when exporting Outcome for past Academic Period
- Implemented: Add Export button function - Institutions > General > Contacts > Institution
- Implemented: Add Export button function - Institutions > Examinations > Exams
- Bug Fixed: Institution > Performance > Outcome: Outcomes not listing the correct Grade
- Bug Fixed: Administration > System Setup > Field Options: Delete Training Achievement Types
- Bug Fixed: Institutions > Academic > Programmes: Extra Subjects Assigned to Each Grade
- Bug Fixed: Administration > System Setup > Field Options: Increase Character Limit for Student Behavior and Character Classification
- Bug Fixed: Institutions > Infrastructure > Overview: Data should be related to the academic year chosen on the main page when exporting.
- Bug Fixed: Institutions > Infrastructure > Overview: The infrastructure Area should be listed in the report (Land Area, Building Area, Floor Area, and Room Area)
- Bug Fixed: Institution > Staff: Email field in Staff is greyed out and cannot be edited
- Bug Fixed: Institutions > Students: Class dropdown is not populated when selecting class

### [3.68.1] - 2021-08-16
- Implemented: Add additional filters and columns to the Absence list view
- Bug Fixed: Institution > Student > Academic > Outcome: Subjects listed for student do not tally with the Subjects student is taking
- Bug Fixed: Institutions > Students: No Available Grades for Graduation in the new year
- Bug Fixed: Optimise the migration script created in POCOR-5947 and Writing an SQL statement to count the records

### [3.68.0] - 2021-08-11
- Implemented: Develop a function to delete behaviours
- Bug Fixed: Administration > System Setup > Labels: To create navigations for the word "Requester"
- Implemented: Add Export button function - Institutions > Infrastructures > WASH > Hygiene
- Implemented: Add a function to delete reports
- Bug Fixed: Administration > Security > Roles: Not able to edit Permission
- Bug Fixed: Administration > System Setup > System Configuration > Webhooks: Academic Period Webhook does not include the parent academic period ID
- Bug Fixed: Migration Script: Update the migration script for POCOR3804 to cater for special characters.
- Bug Fixed: Institutions > Academic > Programmes: 404 Error when deleting a programme
- Bug Fixed: Administration > Profiles > Students: Other grades from other institutions added to the queue and cannot generate profiles for last year students

### [3.67.3] - 2021-08-03
- Bug Fixed: Administration > System Setup > Localization > Translations: Remove Nursery from Translation
- Bug Fixed: Administration> Examinations > Centres > Add: Exam Centre was not created when selecting All Institutions
- Bug Fixed: Institution > Performance > Assessment: Student from a Multigrade class is appearing in both grades in Assessment page
- Bug Fixed: Personal > Student > Academic > Outcomes tab: User cannot see all subjects
- Bug Fixed: Institutions > Meals > Students: Display the Meals Received section wrongly, Displays "None" instead of "Meal Received"
- Bug Fixed: Institution > Academic > Classes: Students who are promoted without selecting next class will not be found in class
- Bug Fixed: Institutions > Staff > Edit : Issues with editing staff's employment
- Bug Fixed: Administration > System Setup > Field Options: 404 error when he is trying to delete a Student Absence Reason
- Bug Fixed: Institutions > Academic > Subjects-Cannot remove extra subjects

### [3.67.2] - 2021-07-23
- Bug Fixed: Institution > Academic > Associations: Unable to add new record
- Implemented: Add Export button function - Institutions > Staff > Staff1 > Career > Positions (include institutions position type start end and status)
- Implemented: Add Export button function - Institutions > Finances > Budget
- Implemented: Add Export button function - Institutions > Finances > Expenditure
- Bug Fixed: Institution > Survey > Forms: Date Enabled was set to a future date, but user is still able to view Survey Form
- Bug Fixed: Institution > Staff > Career: Staff End of Assignment: Assignee section combines different users in one group
- Bug Fixed: Reports > Surveys: Academic Period should be before Survey Form
- Bug Fixed: Institution:404 error when creating a new institution when there are no institutions and deleting it
- Bug Fixed: Administration > Security > Roles: Page is stuck after trying to grant permission

### [3.67.1] - 2021-07-09
- Implemented: Add default identity, staff position and add date range filter to Reports > Institution > Staff leave
- Bug Fixed: Institution > Attendance > Students: Student has Enrolled status but is not appearing on Attendance page
- Implemented: OpenEMIS Core: Webhook Education Structure System - Update
- Implemented: Add Export button function - Institutions > General > Contacts > People

### [3.67.0] - 2021-07-02
- Bug Fixed: Administration > Survey > Forms > Questions tab > Edit > Delete: Options from Questions was deleted but was not removed
- Bug Fixed: Administration > System Setup > Education Structure: Encountered 404 error when copying data on Systems tab

### [3.66.5] - 2021-06-29
- Bug Fixed: Administration > Performance > Assessment > Assessment Period > Add: Encountered 404 error upon saving
- Bug Fixed: Administration > Security > Permission > Personal tab: To enable Execute function for Report Cards

### [3.66.4] - 2021-06-23
- Implemented: Add a function to attach multiple files under the student and staff health feature
- Implemented: Change password reset request email subject to application name
- Implemented: Add Export button function - Institutions > Staff > Appointments > Positions
- Bug Fixed: Institutions > School > Students > Students Transfer Out: Auto Assignee in student transfer showing as unassigned
- Bug Fixed: Workflow Rule was not configured but it is processing
- Bug Fixed: Assessment Mark Placeholders in Report Cards
- Bug Fixed: Administration > Security > Roles > Permission: Unable to save record
- Bug Fixed: Institution > Performance > Outcomes: User is able to mark Outcomes for student who is not taking the Subject selected
- Bug Fixed: Administration > Security > Groups > Edit: Encountered 404 error when adding a new use

### [3.66.3] - 2021-06-18
- Bug Fixed: Institution > Students > Promote: There is no option to select for Next Class field
- Bug Fixed: Directory: User who is a Student and a Staff has only 1 record in Directory page
- Bug Fixed: Institution > Academic > Feeders > Outgoing: User is given security permission to delete record but is unable to do so
- Implemented: Update Export button function - Institutions > General > Overview (include custom fields contacts and shifts)
- Bug Fixed: Administration > Security > Roles > Permission: Permission missing for Finance > Income, Budget and Expenditure
- Bug Fixed: Administration > System Setup > Academic Period: Start Date changes when student is successfully Transferred to a new Institution
- Bug Fixed: Institution > Bulk Transfer: To allow user to select the same Grade that student is currently in for the Next Institution
- Bug Fixed: Administration > System Setup > Localization > Translations: Word/ phrases not created
- Bug Fixed: Institutions > General > Map > Export
- Bug Fixed: Administration > System Setup > Administrative Boundaries > Areas (Administrative) tab: Encountered 404 error
- Bug Fixed: Institution > Staff > Transfer: To make Position End Date and Start Date fields mandatory fields

### [3.66.2] - 2021-06-12
- Bug Fixed: Reports > Institutions: Progress Loading bar image is different between RTL and LTR
- Bug Fixed: Administration > Security Groups : Allow the adding of Multiple Roles for the same user in User Groups
- Bug Fixed: Administration > System Setup > Custom Field: Mandatory field is missing for Checkbox
- Bug Fixed: Institution > Staff > Pending Change in Assignment: Search function under Staff Pending Change in Assignment is not working
- Bug Fixed: Institutions > Academic > Programmes: Education Subjects on List page are not reflected
- Bug Fixed: Administration > Training > Results: Search field not working
- Bug Fixed: Reports > Students Report : Add Institutions information in existing report
- Bug Fixed: Institutions > Attendances > Students > Import: Unable to Import even though all fills were filled up
- Bug Fixed: Administrations > System Setup > Attendances > Status: No error validation when duplicate records are created
- Bug Fixed: Administration > Security > Roles > Add/Edit page : Include Security Role code field in page
- Bug Fixed: Reports > Directory > User Default Identity report: To add Username column in the report
- Bug Fixed: Reports > Students > Student Health Report : Page Loading Issue
- Bug Fixed: Administrations > System Setup > Localizations > Translations: Missing Translations
- Bug Fixed: Reports > Students > Student Health Report > Overview: Transferred student still appear in the Institution which student was Transferred Out from
- Implemented: OpenEMIS Core: Webhook Education Area - Create
- Implemented: OpenEMIS Core: Webhook Education Area - Delete
- Implemented: OpenEMIS Core: Webhook Education Structure Level - Create
- Implemented: OpenEMIS Core: Webhook Education Structure Level - Update
- Implemented: OpenEMIS Core: Webhook Education Structure Level - Delete
- Implemented: OpenEMIS Core: Webhook Education Structure Subject - Update
- Implemented: OpenEMIS Core: Webhook Education Structure Subject - Delete
- Implemented: OpenEMIS Core: Webhook Education Structure Grade Subject - Create
- Implemented: OpenEMIS Core: Webhook Education Structure Grade Subject - Update
- Implemented: OpenEMIS Core: Webhook Education Structure Grade Subject - Delete
- Bug Fixed: Report > Institution > Student Attendance Summary report: Education Grade listed not correct
- Bug Fixed: Administration > System Setup > Academic Period > Delete: Encountered 404 error upon deleting the record
- Bug Fixed: Institution > Appointment: To add "s" at the end of Appointment
- Implemented: Add Export button function - Institutions > General > Map

### [3.66.1] - 2021-06-04
- Bug Fixed: Profiles > Contacts tab : Allow user to add contact information
- Bug Fixed: Institution > Infrastructure : Unable to delete infrastructure
- Bug Fixed: Reports > Institution > Students/Staff: To add Sector and Locality columns in the reports
- Bug Fixed: Institutions > Staff > Professional > License > Edit : Allow user to edit the License Type dropdown
- Bug Fixed: Update Reports > Students > Contacts
- Bug Fixed: Rename Profile module to Personal
- Bug Fixed: Administration > System Setup > Education Structure > Programmes: Next Programme was not copied when user copied from the current Academic Period to next Academic Period
- Bug Fixed: Reports > Students > Student Health Report > Overview: Student without Middle and Third Name has a big gap in between the First and Last Name
- Implemented: OpenEMIS Core: Webhook Education Structure Cycle - Create
- Implemented: OpenEMIS Core: Webhook Education Structure Cycle - Update
- Implemented: OpenEMIS Core: Webhook Education Structure Cycle - Delete
- Implemented: OpenEMIS Core: Webhook Education Structure Programme - Create
- Implemented: OpenEMIS Core: Webhook Education Structure Programme - Update
- Implemented: OpenEMIS Core: Webhook Education Structure Programme - Delete
- Implemented: Bug Fixed: OpenEMIS Core: Webhook Education Structure Grade - Create
- Implemented: OpenEMIS Core: Webhook Education Structure Grade - Update
- Implemented: OpenEMIS Core: Webhook Education Structure Grade - Delete
- Implemented: OpenEMIS Core: Webhook Education Structure Subject - Create
- Implemented: OpenEMIS Core: Webhook Academic Period - Create
- Implemented: OpenEMIS Core: Webhook Academic Period - Update
- Bug Fixed: Institution > Performance > Assessment > Import: Add Education Subject field on the Import Summary page
- Implemented: Institutions > Infrastructure > Overview > Rooms : Add a new field called area

### [3.66.0] - 2021-05-28
- Bug Fixed: Institutions > Performance > Report Cards: Report Cards remained In-Progress
- Bug Fixed: Institution > Staff > Edit: Remove Default Start Date for Staff Change of Start Date
- Bug Fixed: Meals Modules: Add 's' to Distribution and Meal Programme
- Bug Fixed: Reports > Institutions > Subjects: Data not reflected correctly on the report
- Bug Fixed: Institution > Appointment > Duties > Add: Unable to add Head of Department
- Bug Fixed: Institution > Attendance > Student: All Week page is not reflecting the attendance

### [3.65.4] - 2021-05-24
- Bug Fixed: Institution > Student > Transfer: Start Date and End Date is reflected incorrectly
- Implemented: Changes to Data Archiving feature in OpenEMIS Core - Part II
- Implemented: Remove default date for student / staff actions

### [3.65.3] - 2021-05-21
- Bug Fixed: Institution > Performance > Assessment: Student who had Withdrawn/Transferred Status in 1 class and Enrolled Status in another class from the same Institution has Enrolled Status for both class in Assessment page
- Bug Fixed: Administration > System Setup > Education Structure > Programme > Add: Upon adding a new record, the record is not reflected on the List page
- Bug Fixed: Report > Institution > Student Attendance Summary report: Education Grade and Report End Date are not correct
- Bug Fixed: Reports > Institution > Infrastructure Needs: Changes to reports columns
- Bug Fixed: Institution > Performance > Assessment > Import: Issues with Import
- Bug Fixed: Institution > Student > Pending Transfer Out: Bulk Transfer page missing
- Bug Fixed: Institution > Attendance > Student: Attendance marked on Fridays disappeared
- Bug Fixed: Directory > Add: Encountered error while adding users with Users Type
- Bug Fixed: Administration > System Setup > Risk: 504 error encountered when generating risk for all Institutions	
- Implemented: Add area filter to the staff and student profile feature
- Bug Fixed: Institution > Attendance > Students: Unable to view students Attendance even though the students are assigned to a class
- Bug Fixed: Institution > Survey > Forms: Repeater Question is not saving the Date of Birth correctly
- Bug Fixed: Reports > Institutions > Student Body Mass report: Changes to the report
- Bug Fixed: Institution > Student > Meals: To remove "Total Paid" on the list page
- Bug Fixed: Institution > Infrastructure > Overview > Export: Encountered 404 error
- Bug Fixed: Institution > Student > Add: Education Grade field is listing Education Grade from all Academic Period
- Bug Fixed: Institution > Performance > Assessments: Sys Admin unable to edit Assessment. Edit button is missing.

### [3.65.2] - 2021-05-12
- Bug Fixed: Installer creates database without tables
- Bug Fixed: Institution > Student > Transfer: Student's Start Date and End Date upon approval did no match with the Academic Period
- Implemented: Report > Students > Student Out of School Report: add / remove columns

### [3.65.1] - 2021-05-07
- Bug Fixed: Institution > Survey > Forms: Edited record disappeared
- Bug Fixed: Institution > Student > Pending Transfer In: After successful Bulk Student Transfer In process, notification is incorrect
- Bug Fixed: Directory > Search: Error encountered when click on a user without selecting User Type
- Bug Fixed: Institution > Performance > Assessment: Homeroom Teacher is able to edit marks even though the Homeroom Teacher is not assigned to any Subjects
- Bug Fixed: Institutions > Finance > Budget/Income/Expenditure : Remove the word PM
- Bug Fixed: Institution > Student > Academic > Programmes tab: End Date is showing incorrect date for students with Withdrawn status
- Bug Fixed: Institution > Staff > Career > Leave tab: Leave filter not able to filter Staff Leave Type accordingly### [3.65.1] - 2021-05-07

### [3.65.0] - 2021-04-30
- Implemented: Changes to Data Archiving feature in OpenEMIS Core
- Implemented: Improvement of the Workflow module
- Bug Fixed: Institution > Attendance > Student > All Day > Export Page
- Bug Fixed: Institution > Meals > Students Dashboard Statistics
- Bug Fixed: Directory > Student > Academic > Risk page
- Bug Fixed: Profile > Guardian > Student > Academic page

### [3.64.4] - 2021-04-22
- Implemented: Add an option to modifying the student grade and specialty
- Bug Fixed: Institutions > Staff > Finance > Payslip > Edit: Unable to edit record
- Bug Fixed: Institutions > Staff > Career > Associations : Issues for staff
- Bug Fixed: Institutions > Attendance > Student: Secondary Teacher unable to mark attendance for the Class he is assigned to
- Bug Fixed: Institutions > Performance > Report Cards: Unable to generate Report Card
- Bug Fixed: Institutions > Student > Promote: Education Grade is not reflecting based on the Academic Period selected
- Bug Fixed: Institutions > Report Cards > Comments: Unable to view All Subjects comments even though security permission is given
- Bug Fixed: Institutions > Cases > Student Attendance : Set All for Class filter dropdown as Default
- Bug Fixed: Administration > System Setup > System Configuration > Automated Student Withdrawal: Encountered 404 error
- Bug Fixed: Administration > System Setup > Field Options > Meal Implementers: Unable to add new record in other language
- Bug Fixed: Administration > Security > Roles > Permission: Delete functions for Timetables are disabled
- Bug Fixed: Profile > Workbench > Cases: There are Open Cases in the assignee workbench even though the Cases have been closed
- Bug Fixed: Ensure that system shows education structure from the correct academic period

### [3.64.3] - 2021-04-16
- Bug Fixed: Institutions > Report Cards > Comments: Student transferred to another school, but report card record is still available in the previous school
- Bug Fixed: Institutions > Academic > Classes: When a Student gets transferred back into the same school in the same year, student is not showing in the list of Unassigned students
- Bug Fixed: Institutions > Attendance > Student: Withdrawn student still appear on Attendance page
- Bug Fixed: Institutions > Staff > Finance > Payslip > Add: Unable to add record
- Bug Fixed: Institutions > Report Cards > Comment: Homeroom Teacher unable to input/edit comment
- Bug Fixed: Institutions > Students > Health > Vaccinations > Delete: Delete Prompt header is reflecting Immunizations
- Bug Fixed: Institutions > Performance > Competencies > Import: There is no Option to select Class
- Bug Fixed: Reports > Institution > Infrastructure: Changes to reports field
- Bug Fixed: Reports > Institutions > Institutions > View: View format is incorrect
- Bug Fixed: Administration > Workflow: Edit and Delete check/uncheck function is not working
- Bug Fixed: API: The list of Absence -Excused Reasons are not listed in the same order as in Student Attendance page
- Bug Fixed: Directory > Search user: When selecting User Type as Students, the selection listed belongs to Staff
- Bug Fixed: Profile: User Account is only showing First and Last Name

### [3.64.2] - 2021-04-14
- Implemented: Improvement to the school closing process
- Implemented: Improvement to the student overview page
- Implemented: Changes to reports for the Infrastructure module
- Implemented: Improvement of readability of the student status in the current year
- Bug Fixed: Reports > Institution > Students: Withdrawn: Data not reflected on the View page after report has been generated
- Bug Fixed: Reports > Workflow report: Report is remain in In-Progress status
- Bug Fixed: Reports > Institution > Infrastructure report: Add 'All' option for some of the fields
- Bug Fixed: Users > Identities tab > Edit Page : Make Nationality mandatory
- Bug Fixed: Institution > Attendance > Students: If a Multigrade Class period is configured as Subjects, the list of Subjects listed are Subjects from All Education Grade that are assigned to the Multi Grade class

### [3.64.1] - 2021-04-09
- Bug Fixed: Administration > System Setup > Education Structure > Programme: When selecting a past Academic Period filter and then selecting Levels filter, the Academic Period filter reverted to current Academic Period
- Bug Fixed: Administration > System Setup > Academic Period > Edit: An error encountered when editing End Date for a non-current Academic Period
- Bug Fixed: Administration > Profile > Institution and Staff > Add/Edit: Error message shows [Message Not Found]
- Bug Fixed: Administration > Examinations > Centres > Add: 404 error encountered for Existing Institution with 1 Institution
- Bug Fixed: Administration > System Setup > Education Structure > Programmes/Grades : Unable to save if there is an existing Programmes/Grades with the same code
- Bug Fixed: Institutions > Academic > Schedules > Timetable > Timetable tab: Overview button is missing
- Bug Fixed: Institutions > Academic > Schedules > Timetables Edit Page : System should allow user to add lessons without selecting a room
- Bug Fixed: Institutions > Students > Withdrawn : Search is not working
- Bug Fixed: Institutions > Survey > Forms: Checkbox question did not appear in the Repeater Survey Form
- Bug Fixed: Reports > Trainings > Results: Unable to generate report and To add "All Training Courses" selection for Training Course field
- Bug Fixed: Reports > Workflow Records: Institutions > Student Transfer > Receiving: Upon selecting the Institution, the Institution selected was removed from the field
- Bug Fixed: Reports > Directory > User List Report: Add username column
- Bug Fixed: Profile > Guardian > Students > Academic: Guardian is unable to view student Academic page
- Bug Fixed: Workbench > Survey: Survey does not appear in workbench until user access institutions survey manually

### [3.64.0] - 2021-04-06
- Implemented: Installation Wizard

### [3.63.2] - 2021-04-01
- Bug Fixed: Number appearing when editing Institutions > Survey > Forms page
- Bug Fixed: Issues when viewing Students data in Guardian Login > Profiles > Students page

### [3.63.1] - 2021-03-25
- Implemented: Reports > Staff > Staff Health report
- Bug Fixed: Reports > Students > Student Health report: Changes to report
- Bug Fixed: Institutions > Student > Pending Transfer In > Pending Approval from Receiving Institution: Error

### [3.63.0] - 2021-03-19
- Implemented: Student Profile feature
- Implemented: Changes to daily recording of Meal distribution to students
- Bug Fixed: Administration > System Setup > Attendances > Attendances tab : The period ID shuffles across attendance periods when it is reordered. This can create data inconsistencies in report
- Bug Fixed: Administration > System Setup > System Configuration > Coordinates: To allow decimal input
- Bug Fixed: Administration > System Setup > System Configuration > Profile Completeness : Ability to configure features included in profile completeness
- Bug Fixed: Institutions > Academic > Programmes > Edit: Upon editing page without checking any Subjects and saving record, 404 error encountered
- Bug Fixed: Institutions > Academic > Subjects > View: Student is having both Withdrawn and Enrolled Status in Subjects page even though student is currently having Enrolled status
- Bug Fixed: Institutions > Students > Individual student > Academic > Outcomes tab > Subjects dropdown showing unassigned subjects

### [3.62.3] - 2021-03-15
- Implemented: Feature for school activities/houses/clubs
- Implemented: Enhancement of Translations
- Implemented: Improvement of the school closing process changes
- Bug Fixed: Institutions > Surveys > Forms : Unable to save even though mandatory fields are entered
- Bug Fixed: Institutions > Academic > Programme > Add/Edit: Number of Subjects listed is not the same as number of Subjects configured in Education Structure
- Bug Fixed: Institutions > Academic > Subject: Multigrade Class was created but only 1 Subject has Subject allocated for the Grades in the Multigrade
- Bug Fixed: Institutions > Academic > Subjects > View: Student who was Withdrawn and Enrolled back in the same Institution is still having Withdrawn Status in Subjects page
- Bug Fixed: Institutions > Add page : Unable to save due to unknown error
- Bug Fixed: Institutions > Infrastructure > Overview: Unable to edit record
- Bug Fixed: Institutions > Meals/ Institutions > Infrastructures : Menu for Infrastructure is hidden in Meals
- Bug Fixed: Institutions > Survey: Data is missing upon saving Survey Form
- Bug Fixed: Profile > Staff > Career > Classes tab: Encountered 404 error
- Bug Fixed: Report > Institutions > Staff Leave Report: Changes to report
- Bug Fixed: Report > Institutions > Staff Attendance Report: Changes to report
- Bug Fixed: Administration > Security > Roles > System Roles: Re-order function is not working

### [3.62.2] - 2021-03-05
- Implemented: Generate Risks for all school at one time in Administration > System Setup > Risks
- Bug Fixed: Profile > Student > Academic > Risk: 404 error upon viewing the Risk record
- Bug Fixed: Institutions > Meals > Students > Export: Name column only has First Name of students
- Bug Fixed: Institution > Attendance > Staff: When editing the Time in and Time Out, the up and down button for the minutes should be increased or decreased by 1 instead of 15
- Bug Fixed: Reports > Institutions > Programmes: Missing Programmes column
- Bug Fixed: Administration > System Setup > Localization > Translations: Added new data for Infrastructure Needs report
- Bug Fixed: Reports > Institution > Student Absence report: Changes to the report
- Bug Fixed: Profile > Student > Academic: Academic Page is missing
- Bug Fixed: Institutions > Students > Academic > Programmes tab: Student's Start Date was edited after being Admitted to a new Institution but the new Start Date did not reflect in student's Academic page

### [3.62.1] - 2021-02-26
- Implemented: Added extra columns for absence reasons to Attendance Report
- Implemented: Staff Profile feature
- Implemented: Enhancement of Drop-Out and Withdraw function
- Implemented: Enhancement of Student Transfer function
- Bug Fixed: Reports > Profile: Upon clicking the generate button, Profiles were not being generated
- Bug Fixed: Institutions > Academic > Classes > Add: Unable to select Homeroom Teacher is shift field has been selected
- Bug Fixed: Institutions > Students > Import > Import Student Guardians: Add Guardian National ID column
- Bug Fixed: Institutions > Attendance > Student: Multigrade Teacher unable to mark attendance
- Bug Fixed: Institutions > General > Map: Latitude Length and Longitude Length is not reflecting the length that is configured in System Configurations
- Bug Fixed: Institutions > Students > Bulk Promote: When selecting Promoted, the Next Grade field should not be mandatory
- Bug Fixed: Administration > Education Structure > Programmes > Edit: Record disappeared after edit
- Bug Fixed: Staff Payslips API: API Error

### [3.62.0] - 2021-02-19
- Implemented: Infrastructure module - Export feature
- Implemented: Enhancement of the Core survey module: survey school coverage feature
- Implemented: Staff Payslips feature
- Implemented: Changes to student and staff health vaccination
- Implemented: Import feature for importing the student marks on the assessments from Excel
- Implemented: Allow user to view the reports in browser and add export / print the report
- Implemented: Improvement of the Workbench functions
- Implemented: Import Staff Salaries function
- Bug Fixed: Institutions > Meals > Students: To add All Days page
- Bug Fixed: Institutions > Students > Meal: Add permission to view and allow students to view their own student meal page
- Bug Fixed: Reports > Workflows: Add Areas to filter institutions list
- Bug Fixed: Institutions > Student > Academic > Programmes: End Date was not update when Academic Period End Date was changed
- Bug Fixed: Daily recording of Meal distribution issue
- Bug Fixed: Institutions > Attendance > Student: Student Transferred still appears in both Institutions if Transfer is in the middle of the week
- Bug Fixed: Institutions > Staff > Career > Class: Staff is assigned as Secondary Teacher but did not appear in Class tab
- Bug Fixed: Institutions > Survey > Forms: Forms with sections that have special characters is not working
- Bug Fixed: Institutions > Staff > Salary: Data is not saved in staff salary transactions table

### [3.61.10] - 2021-02-09
- Bug Fixed: Institutions > Attendance > Students: Student transferred to a new Institution and then transferred back to the old Institution has double record in Attendance page
- Bug Fixed: Staff > Institution > Staff > Pending Transfer In > Approve: Encountered 404 error
- Bug Fixed: Reports > Workflows: Workflow Records - Institutions > Student Transfer > Receiving - Done report does not generate.
- Bug Fixed: Reports > Institution > Committees Report (PTA and School Board): No data generated and changes to Columns and Filter

### [3.61.9] - 2021-02-05
- Bug Fixed: Reports > Institutions > Committees: Not generating
- Bug Fixed: Reports > Institutions > Class Attendance Marked Summary: the selectable date range is incorrect
- Bug Fixed: Reports > Institutions > Student Absence report: Changes to optimise generation
- Bug Fixed: Reports > Institutions > Students > Import Extracurricular: Remove OpenEMIS ID in reference tab
- Bug Fixed: Reports > Institutions > Student Absence report: changes
- Bug Fixed: Reports > Institutions > Student Attendance Summary: Not generating
- Bug Fixed: Reports > Institutions > Income and Expenditure report: To add From Date and To Date on the report generation page
- Bug Fixed: Reports > Institutions > Infrastructure > Room: Progress bar moves but does not complete
- Bug Fixed: Profile > Student > Academic > Report card and Risks tab : System should not show record for all students
- Bug Fixed: Profile > Student > Academic > Risk tab: 404 error

### [3.61.8] - 2021-02-04
- Bug Fixed: Profile > Student > Academic > Subjects, Absence, Outcomes, Competencies tab : System should not show record for ALL students

### [3.61.7] - 2021-02-02
- Bug Fixed: Institution > Attendance > Students: Unable to view attendance and Secondary Teacher should be able to view and mark attendance

### [3.61.6] - 2021-01-30
- Implemented: Export Institutions > Visits
- Bug Fixed: Institution > Staff > Professional > Qualifications/License tab > Add: 404 error
- Bug Fixed: Profile and Directory pages: Encountered 404 error
- Bug Fixed: Administration > Training > Courses > Add: 404 error
- Bug Fixed: Reports > Institutions > Student Attendance Summary: Excel tab do not tally with the data on the Excel sheet
- Bug Fixed: Institution > Students > Pending Transfer In/Out: Student awaiting for transfer with Open status not appearing in Pending Transfer In/Out
- Bug Fixed: Institutions > Performance > Assessments : Students that are transferred out of school and get transferred back into same school status is not showing enrolled
- Bug Fixed: Institutions > Attendance > Students > Export: Export file is not reflecting data correctly
- Bug Fixed: Profiles > Students > Academic > Classes tab : System should not show record for ALL students
- Bug Fixed: Administration > Academic Periods : Setting academic period to current should copy data from previous years
- Bug Fixed: Institutions > Attendance > Students: Transferred student appeared in the Attendance list even before her Start Date
- Bug Fixed: Workbench > Survey: Survey does not appear in workbench until user access institutions survey manually
- Bug Fixed: Institution > Assessments : Missing marks for a specific class/subject
- Bug Fixed: Institutions > Classes > Add : List of Homeroom/Secondary teacher is not populated
- Bug Fixed: Institution > Attendance > Staff > Edit: Time in reverted to default time which is 7am after editing the Time In and Time Out

### [3.61.5] - 2021-01-21
- Implemented: Improve readability of the student status in the current year
- Implemented: Improvement of the school closing process
- Implemented: Export staff extracurricular activities
- Implemented: Reports > School Profile Report
- Bug Fixed: Institutions > Students > Nationalities tab > Add/Edit: Validate button is not validating Identity Number correctly
- Bug Fixed: Reports > Student > Subject and Book List: Issues
- Bug Fixed: Institutions > Students > General > Identities tab: Issue Date and Expiry Date to remove default date
- Bug Fixed: Institutions > Performance > Report Cards: No Download PDF for bulk download
- Bug Fixed: Reports > Staff > Position Summary Report : Changes
- Bug Fixed: Reports > Students > BMI Status Report : Issues
- Bug Fixed: Reports > Students > Risk Assessment Report : Changes
- Bug Fixed: Institutions > Committees Add/Edit page
- Bug Fixed: Add User from External Source: OpenEMIS ID should be the same as from OpenEMIS Identity for the same user
- Bug Fixed: Reports > Institution > Guardians Report: Changes
- Bug Fixed: Reports > Institutions > Staff Attendance/Staff Leave: Include columns
- Bug Fixed: Reports > Students > Students with Special Needs: Changes
- Bug Fixed: Reports > Students > Not Assigned to a Class: Changes
- Bug Fixed: Reports > Students > Enrolment Summary: Changes
- Bug Fixed: Institutions > Finances > Budget/Income/Expenditure : Budget appears across all Schools and user unable to view attachments
- Bug Fixed: Institutions > Staff > Salaries : Remove additions, deductions column from staff_salaries table
- Bug Fixed: Profiles > Students > Guardian : Slow query when accessing this page
- Bug Fixed: Institutions > Students > Import: To allow other users besides System Administrator to Import Extracurricular

### [3.61.4] - 2021-01-08
- Bug Fixed: Reports > Institutions > Body Masses : Remove Type filter from report generation to enable user to generate report for all schools
- Bug Fixed: Reports > Institution > Infrastructure Report
- Bug Fixed: Institution > Appointment > Duties: 404 error
- Bug Fixed: Security > Roles > Permissions : Allow users to enabled/disable View for Assessment/Attendance Archive buttons
- Bug Fixed: Reports > Students > Student Health Reports : Changes in report
- Bug Fixed: Reports > Institution > Staff Leave: To add Custom Fields on the report
- Bug Fixed: Institution > Academic > Classes: Unable to View/Edit record

### [3.61.3] - 2021-01-06
- Bug Fixed: Profile > Student > Academic > Behaviour tab: Student is able to see all Behaviour records in the system even though the records do not belong to the student
- Bug Fixed: Directory > Add: Encountered 404 error
- Bug Fixed: Institution > Students > Nationalities: Identity is not read-through even though the identity has been linked to the Nationality selected
- Bug Fixed: Reports > Institution > WASH Report
- Bug Fixed: Reports > Institutions > Classes/Subjects Report is not generating report
- Bug Fixed: Report > Institution > Classes
- Bug Fixed: 1.04 Reports > Institution > Subject Report

### [3.61.2] - 2020-12-30
- Bug Fixed: Student Profiles > Report Cards feature
- Bug Fixed: Institutions > Students > Undo feature
- Implemented: Improve management of student nationalities

### [3.61.1] - 2020-12-24
- Implemented: Enable Changes in the Education Structure across school years
- Bug Fixed: Institution > Performance > Assessment: Only show assigned subjects
- Bug Fixed: Issues with Archive feature

### [3.61.0] - 2020-12-22
- Implemented: Education System setup
- Bug Fixed: Webhook Institution Create/Update: To include institution area education ID and institution area administrative ID
- Bug Fixed: Webhook Subject create/update: To include institution classes name, institution classes ID, education grades ID, education subjects ID
- Bug Fixed: Webhook Class Create/Update: To include education grade ID
- Bug Fixed: Webhook Security User delete
- Bug Fixed: Webhook Student/Staff Delete: To include institution ID
- Bug Fixed: API endpoints to return JSON response and not redirects to the sign-in page
- Bug Fixed: Institution > Report Cards > Comments: Total Mark for Assessment is not reflecting even though Total Mark is filled up in Assessment page

### [3.60.0] - 2020-12-11
- Implemented: Develop a function to show percentage of user profile data completion
- Implemented: Develop Data Archiving feature
- Implemented: Enhancement of the OpenEMIS mapping features
- Bug Fixed: Reports > Institution > Add > WASH Report : Changes in WASH report page
- Bug Fixed: Administrations > System Setup > APIs : Unable to change User Authentication API security permission

### [3.59.1] - 2020-12-05
- Implemented: Quick Search and Advanced Search option for Institution > Students List > Withdrawn
- Implemented: Enable Guardians to access their pupil's records
- Bug Fixed: Institution > Performance > Assessments > Edit: Marks are not displaying for Assessments with more than one Assessment Period
- Bug Fixed: Reports > Survey: Data reflected incorrectly upon generating and downloading the report
- Bug Fixed: Institutions > Performance > Assessment: Edit Permission do not work for Homeroom Teacher role
- Bug Fixed: Remove the Institution Class Subjects shell script as it keeps running in the background
- Bug Fixed: Validate Report Cards / Outcome / Competency Comments - Comments cannot start with special characters

### [3.59.0] - 2020-12-02
- Implemented: Enhancement of the Core survey report module
- Implemented: Reports for the Infrastructure module
- Implemented: Automation of a revised Web GIS input file and API for user authentication
- Bug Fixed: Student Attendance POST API

### [3.58.3] - 2020-11-27
- Implemented: Add Results and Comments tabs under Institution > Student > Academic Outcomes
- Implemented: Add a chart for student/staff attendance to institution dashboard
- Implemented: Reports > Institution > Finance (Income and Expenditure) Report
- Bug Fixed: Import Extracurriculars: Changes to the Import Template
- Bug Fixed: Institutions > Students > Academic > Competencies tab: Competencies filter list down all Competencies even though student is not taking all
- Bug Fixed: Institutions > Attendance > Students: Add an Education Grade field
- Bug Fixed: Institutions > Attendance > Students: Disable edit for future date attendances
- Bug Fixed: Reports > Institutions > Special Needs Facilities: Changes to the report and filters
- Bug Fixed: Reports > Students > Guardians: Add an Institution filter option and an Institution column in Guardians report
- Bug Fixed: Institution > Academic > Schedules: Schedules not found even though user has been given the Permission rights

### [3.58.2] - 2020-11-19
- Data Archiving feature in OpenEMIS Core
- Develop Reports > Directory > User List
- Develop API Feature student assessment (write)
- Develop API Feature student assessment (read)
- Develop Staff Duties feature
- Develop Export Subject List in Institutions > Subjects Page
- Develop Export Class List Institutions > Class Page
- Develop Reports > Staff > Duties Report
- Develop Reports > Institution > Summary Report
- Bug Fix in Institution > Finance > Expenditure > Add page
- Bug Fix in Institution > Finance > Income > Add page
- Bug Fix in Institutions > Performance > Assessments page
- Bug Fix in Institution > Attendance > Students page
- Bug Fix in Institutions > Students > Academic > Extracurricular page
- Bug Fix in Institution > Students > Import > Import Extracurricular feature
- Bug Fix in student overview page

### [3.58.1] - 2020-11-03
- Implemented: Webhook Feature class (delete)
- Implemented: Webhook Feature staff (delete)
- Implemented: Webhook Feature student (delete)
- Implemented: Webhook Feature subject (delete)
- Implemented: Develop a function to view students report cards online
- Bug Fixed: Institutions > Forms > Survey : System does not save mandatory dropdown fields when user clicks on save
- Bug Fixed: Administration > Survey > Forms: Survey created with "Open" status is still resulting in Institutions having "Not Completed" status in the Survey report
- Bug Fixed: Institution > Attendance > Staff/Student : Replace BEMIS ID with OpenEMIS ID
- Bug Fixed: Administration > Survey > Forms > Forms tab: To allow Repeater questions in Surveys
- Bug Fixed: Institutions > Attendance : Set default height for table row
- Bug Fixed: Institutions > Attendance : Set default height for table row

### [3.58.0] - 2020-10-27
- Implemented: Allow students from different class to be combined into the same subjects / Allow students from same class to split across multiple subjects
- Implemented: Administration > System Setup > Attendance - Student Mark Types: reorder function
- Implemented: Webhook Feature staff (update)	
- Implemented: Webhook Feature programme (delete)
- Implemented: Webhook Feature programme (update)
- Implemented: Webhook Feature programme (create)
- Implemented: Webhook Feature institution (delete)
- Implemented: Webhook Feature institution (update)
- Implemented: Allow user to set dates to Administrations > Attendance configurations
- Implemented: Add Subject filter to Class Attendance Marked Report 
- Implemented: Add a case workflow for unmarked attendance
- Bug Fixed: Webhooks: Missing field output after Update Programme has been triggered in Core
- Bug Fixed: Webhooks: Missing field output after Create Programme has been triggered in Core
- Bug Fixed: Webhooks: Missing field output after Update Staff has been triggered in Core
- Bug Fixed: Webhooks: Missing field output after Create Staff has been triggered in Core
- Bug Fixed: Webhooks Institution Delete: To remove some Webhooks field output
- Bug Fixed: Webhooks Programme Delete: To remove some Webhooks field output
- Bug Fixed: Webhooks Update Programme: Updated Webhooks fields
- Bug Fixed: Webhooks Create Programme: Updated Webhooks fields
- Bug Fixed: Webhooks: When Class is created in Core and Subjects are automatically created, Create Subject was not triggered in Webhooks
- Bug Fixed: Webhooks: Missing field output after Create Staff has been triggered in Core
- Bug Fixed: Login: 404 Error Message encountered upon successful login
- Bug Fixed: Institution > Attendance > Students: When changing Class dropdown, the page loads and it keeps loading

### [3.57.10] - 2020-10-02
- Implemented: Webhook Feature student (update)
- Implemented: Webhook Feature student (create)
- Implemented: Webhook Feature subject (update)
- Implemented: Webhook Feature subject (create)
- Implemented: Webhook Feature staff (create)
- Bug Fixed: Institution > Academic > Schedules > Timetable > Timetable tab: Rooms field has no option
- Bug Fixed: Administration > System Configuration > Webhooks : Add ID to Class Create output
- Bug Fixed: Webhooks Output for Create Class: Missing fields in Webhooks Output
- Bug Fixed: Administration > System Configuration > Webhooks : Add institution ID to Institutions Create output
- Bug Fixed: Administration > System Configuration > Webhooks : Add ID to Class Update output
- Bug Fixed: Institutions > Attendance > Students: View and Edit permissions
- Bug Fixed: Institutions > Students/Staff > Add : Unable to create users as OpenEMIS ID is showing 1 or 2 digits.
- Bug Fixed: Institutions > Academic > Subjects : Subject list should follow Institution > Programme subject list

### [3.57.9] - 2020-09-25
- Bug Fixed: Webhooks Output for Update Class: Missing fields in Webhooks Output
- Bug Fixed: Administration > Security > Groups : 404 error when creating group that is linked to an institution

### [3.57.8] - 2020-09-22
- Bug Fixed: Institutions > Academic > Subjects: Subjects are not automatically created
- Bug Fixed: System Configurations > Authentication > Other Identity Providers > SAML: Increase the input length of the below fields from 50 to 100
- Bug Fixed: Reports > Institution > Student Attendance Summary Report: Report generated is inaccurate
- Implemented: Webhook Feature institution (create)
- Implemented: Webhook Feature class (update)
- Implemented: Webhook Feature class (create)

### [3.57.7] - 2020-09-17
- Bug Fixed: System Configurations > Authentication > Other Identity Providers > SAML: Increase the input length of the fields from 50 to 100
- Bug Fixed: Reports > Institution > Student Attendance Summary Report: Report generated is inaccurate

### [3.57.6] - 2020-09-10
- Bug Fixed: Institution > Attendance > Students : Access for Secondary Teacher/ Subject Teacher
- Bug Fixed: Institutions > Academic > Subjects: System does not create subjects based on configuration in National Level

### [3.57.5] - 2020-09-07
- Bug Fixed: Institutions > Attendance > Students: Unable to view/mark attendance even though permission for All Classes and All Subjects have been given
- Bug Fixed: Institutions > Performance > Outcomes: Problems viewing all outcomes when editing

### [3.57.4] - 2020-09-01
- Bug Fixed: Report > Institutions > Student Attendance Summary report : Include gender columns
- Bug Fixed: Institutions > Academic > Subjects: Subjects are not automatically created

### [3.57.3] - 2020-08-18
- Bug Fixed: Institutions > Attendance > Students: Unable to view/mark attendance even though permission for All Classes and All Subjects have been given
- Bug Fixed: Institutions > General > Overview: Fax is not reflecting as Mobile after it has been updated in Labels
- Bug Fixed: User > Nationalities : Ordering of nationalities should be the same as ordering of nationalities in Field Options > Nationalities
- Bug Fixed: Administration > System Setup > Education Structure > Grades: Reorder function is not working

### [3.57.2] - 2020-08-12
- Bug Fixed: Institutions > Attendance > Students: Period Names are in the wrong order
- Bug Fixed: Institutions > Attendance > Students: Teachers are able to view/mark attendance of other classes and grades that they are not assigned to

### [3.57.1] - 2020-08-12
- Bug Fixed: Institutions > Academics > Classes: Number of Subjects not reflected
- Bug Fixed: Institution > Attendance > Students: Periods are not displaying accordingly
- Bug Fixed: Administrations > Performance > Assessments > Assessment Periods: Encountered 404 error when editing record
- Bug Fixed: Institutions > Dashboard: Total Number of students should only consist of students with Enrolled Status
- Bug Fixed: Translation : Reports > Institution > Subject Report : Report headers is not translated
- Bug Fixed: Directory > Student > Overview tab: Gender field unable to edit
- Bug Fixed: Institutions > Attendance > Students > All Days filter: Error Encountered
- Bug Fixed: Institutions > Student/Staff > Internal Search: Columns are not resizable

### [3.57.0] - 2020-07-28
- Implemented feature to mark student attendance by subject
- Implemented institution Finance (Income/Expenditure) feature

### [3.54.2] - 2020-07-13
- Bug Fixed: Pages where reordering of items do not save when refreshed
- Bug Fixed: Administration > Survey > Forms: Mandatory Fields are empty but can be Approved

### [3.54.1] - 2020-07-09
- Bug Fixed: Institutions > Examinations > Results > View: 404 error 
- Bug Fixed: Institution > Academics > Programmes > Edit: 404 Error encountered

### [3.54.0] - 2020-07-03
- Implemented Student Extracurricular Activities Import
- Implemented Dhivehi translations to Student Report
- Implemented Download and Export of Class list and Subject list

### [3.53.1] - 2020-6-23
- Bug Fixed: Reports > Remove ABC option from format options
- Bug Fixed: API > Gender not working
- Bug Fixed: Institution > Attendance > Student > Comment box for Reason/Comment not placed accurately in the cell box
- Bug Fixed: Reports > Survey > Status in report is still showing Open when Date Disabled for the survey is changed to a past date

### [3.53.0] - 2020-6-19
- Implemented Reports > Staff Leave Report
- Implemented Reports > Staff > Training Report
- Implemented Reports > Staff > Position Summary Report
- Implemented Reports > Staff Attendance and Leave Reports

### [3.52.0] - 2020-6-10
- Implemented Reports > Students > Risk Assessment Report
- Implemented Reports > Students > Health Report
- Implemented Reports > Students > BMI Status Report
- Implemented Reports > Students > Not Assigned to a Class
- Implemented Reports > Students > Enrolment Summary Report
- Implemented Reports > Students > Special Needs Report
- Implemented Reports > Students > Absent Report
- Implemented Reports > Students > Subject and Book List Report

### [3.51.1] - 2020-6-05
- Bug Fixed: API for Staff Photo > Not able to fetch staff photo
- Bug Fixed: API for fetching of Staff List as per user authentication
- Bug Fixed: API for fetching Institutions as per user login and role
- Bug Fixed: API Staff can only see their own name on Attendance > Staff

### [3.51.0] - 2020-6-04
- Implemented Administration > Attendance: Develop feature to rename Attendance periods	
- Implemented Reports > Institution > WASH Report
- Implemented Reports > Institution > Infrastructure Report
- Implemented Reports > Institution > Special Needs Facilities
- Implemented Reports > Institution > Guardians Report
- Implemented Reports > Institution > Committees Report (PTA and School Board)
- Implemented Reports > Institution > Body Mass Report
- Implemented Reports > Institution > Subject Report
- Implemented Reports > Institution > Classes Report
- Implemented Reports > Student/Staff > Photo Report

### [3.50.3] - 2020-5-08
- Bug Fixed API: Fetch Institutions data on behalf of the user role.

### [3.50.2] - 2020-4-30
- Develop all associated APIs to add an Institution and Student

### [3.50.1] - 2020-4-20
- Bug Fixed Institutions > Performance > Report Cards: Left Navigation Menu collapsed when selecting the last filter on the page
- Bug Fixed Institutions > Examinations > Students: 404 Error when assigning students into Examinations
- Bug Fixed Administration > Workflow > Rules tab > Student Attendance: Missing post events
- Bug Fixed Administration > Report Cards: Configuration for Template generation moved to Administration > Performance > Report Cards
- Bug Fixed Administration > System Setup > Labels: Report Cards Labels
- Bug Fixed Administration > Security > Roles: General Checkbox is not working in RTL Firefox browser
- Bug Fixed Staff Leave: Unable to add leave that spans over multiple academic periods
- Bug Fixed Text areas does not have validation for maximum number of characters resulting in error page
- Bug Fixed General > Error 404 Page: No Arabic version for RTL

### [3.49.1] - 2020-4-15
- Bug Fixed Administration > Security > Users: 404 error when clicking on View and Edit function
- Bug Fixed Administration > System Setup > Localization > Translations: Added "Create New Student"
- Bug Fixed Administration > Survey > Rules: Text in Dropdown boxes get cut off
- Bug Fixed Institutions > Student > Transfer: Student not able to be transferred due to absence record
- Bug Fixed Institutions > Students/Staff: Hide mini dashboard when user selects a non-current Academic Period
- Bug Fixed Institutions > Survey > Forms: To allow at least 5 columns in one view
- Bug Fixed Institutions > Performance > Assessments: If a student is transferred mid year the student's assessments result will not be removed
- Bug Fixed Institutions > Performance > Assessments: Assessment Reports will include students in all statuses
- Bug Fixed Institutions > Classes: Total number of students should not include the count for Repeated students
- Bug Fixed Institutions > Staff > Add: Academic period field removed

### [3.49.0] - 2020-03-30
- Implemented Year Acquired field in Institution > Infrastructure > Overview to be Mandatory
- Implemented the Move of Institutions > Report Cards > Report Cards Statuses to Institution > Performance and rename it to Report Cards
- Implemented a Requester field in Institution > Students > Counselling to record who requested for student counselling
- Implemented a Academic Period filter to Staff > Subjects page
- Implemented Import function for Administration > Performance > Competencies
- Implemented Shifts field on Institution > Staff > Add Staff

### [3.48.3] - 2020-03-12
- Bug Fixed Institutions > Performance > Competencies/Outcomes : Staff unable to view competencies/outcomes of assigned classes/subjects
- Bug Fixed Institutions/Directory > Add User : Unable to save when user enter identity number

### [3.48.2] - 2020-03-07
- Bug Fixed Institutions > Performance > Assessments : User is unable to view classes that have subjects assigned to them
- Bug Fixed where staff with an End of Assignment position get a 'Date from is greater than end date of staff' error when applying for leave
- Bug Fixed Administration > Workflow > Rules > Student Attendances: Missing options for post events assignments
- Bug Fixed Support date plugin for multiple languages
- Bug Fixed where Institutions > Students > Create New Student: Nationalities Order is Incorrect
- Bug Fixed Administration > Textbook > Import: Error 404 when importing records 
- Bug Fixed Institution > Cases > Student Attendance : Set All grades as Default

### [3.48.1] - 2020-03-02
- Bug Fixed for Administration > Security > Roles > System Role: Enabled Delete permission for Student Attendance
- Bug Fixed for Institution > Staff > Staff Release Configurations
- Bug Fixed for Student > Academic > Classes : System does not display student's current class in Classes tab
- Bug Fixed for Administration > Security > Users: Nationality and Identity Type field displays index instead of actual data

### [3.48.0] - 2020-02-19
- Implemented the ability for Secondary Teacher to enter comments on behalf of Homeroom Teacher

### [3.47.1] - 2020-02-12
- Bug Fixed for Leave Application for Staff that has two positions
- Bug Fixed Institution > Academic > Programme: 404 error encountered after creating a Programme
- Bug Fixed Institution > Attendance > Staff: User is not able to remove start and end time
- Bug Fixed Institution > Performance > Assessment > Report: Report generated blank for student who had 0 marks
- Bug Fixed Reports > Institutions > Subjects : To remove Subject Name Column and Include Class Name Column
- Bug Fixed Administration > System Setup > Label : Labels with OpenEMIS ID are not updated with the changes
- Bug Fixed Institution > Report Cards > Comments: Comments not displaying students on 2nd and 4th page
- Bug Fixed Reports > Institutions: New staff attendance report
- Bug Fixed Institution > Attendance > Staff : To develop import feature for new staff attendance

### [3.47.0] - 2020-02-01
- Implemented a new Report: Reports > Students > Guardians
- Implemented a System Configuration option to Enable/Disable the Generate All Button for Student Report Cards
- Implemented Progress indicator for Report Card generation

### [3.46.2] - 2020-01-14
- Bug Fixed Institution > Student > Academic: Withdraw Workflow not completed, but student status is changed to Withdrawn
- Bug Fixed Institution > Student > Academic: Future date Student Withdrawal status did not change when date arrives
- Bug Fixed Institution > Academics > Programmes: When adding a programme there is a 404 Error
- Bug Fixed Institution > Staff > Career > Leave: Staffs who have a Assigned and an End of Assignment Position in the current Institution cannot apply for leave

### [3.46.1] - 2020-01-07
- Implemented Save as Draft button for Graduation process 
- Implemented Institution > Staff > Staff Release : Release To option not mandatory
- Bug fixed student status when Promoted: Institution > Students > Individual Student Promotion
- Bug fixed student status when Withdrawn: Institution > Students > Student > Withdraw
- Bug fixed spelling error for Difficulty: Institutions > Students/Staff > Special Needs > Assessments
- Bug fixed to change status of students who are wrongly assigned to Withdrawn status with a Data Patch
- Bug fixed Examinations > Register (Single and Bulk): 404 Error
- Bug fixed Reports > Institutions > Survey : To differentiate Status column for Completed/Not Completed/Open
- Bug fixed Institutions > Academic > Programmes : Unable to sort according to start date/end date
- Bug fixed Institutions > Student > Attendance (All days/Individual day): Reduce the height of each row
- Bug fixed Institution > Attendance > Student Import: Unable to import Late records

### [3.46.0] - 2019-12-13
- Implemented students with Special Needs report in Reports > Institution 
- Implemented import feature in Staff > Qualification
- Implemented ability to add/remove subjects to/from programmes in Institution > Academic > Programmes
- Implemented ability to show default identity in Institution > Classes/Subjects
- Implemented default identity in Staff > Qualification report

### [3.45.1] - 2019-12-06
- Implemented indication to identify if user is a staff/student  in Institution > Add Students/Staff
- Implemented sort button in Institution > Students > Academic > Programme
- Bug fixed on Administration > Examinations 
- Bug fixed on updating Title and Footer Administration > System Setup > System Configurations > System 
- Bug fixed on displaying custom fields in Directory > General > User Overview
- Bug fixed on Institution > Report Card > Statuses
- Bug fixed on Institution > Staff > Career > Leave 
- Bug fixed on repeating grade in transferred school
- Bug fixed on Institution > Student Promotion/Repeat process
- Bug fixed on Institution > Attendance > Staff 5 minutes interval time

### [3.45.0] - 2019-11-28
- Implemented lesson timetable feature: Institution > Academic > Schedules

### [3.44.1] - 2019-11-01
- Bug fix on Attendance: Changes made in Attendance not reflected in individual student profile.
- Bug Fix on Competencies: Not available in student profile > academic
- Bug Fix on Competencies: Crate permissions for users to grant access for Competencies
- Bug Fix on student status after Promotion and Repeat

### [3.44.0] - 2019-10-25
- Bug Fix on Report > Student Report slow generation
- Implemented Competencies tab to students profile
- Implemented sorting by first name in Classes and Subjects
- Implemented sorting of Subjects Alphabetically when adding subjects on Staff > Career > Subjects > Add page
- Implemented a change of the institution column to comments on Student > Academic > Absences page
- Implemented a new formatting for the Notices box to add a video

### [3.43.9] - 2019-10-22
- Performance > Outcome > Export: Blank fix
- Administration > Performance > Outcomes > Grading Types: 404 error fix
- Index identity numbers in security users table
- Institution > Staff > Career > Leave: Historical leave data
- Administration > Risk : Unable to delete risk criteria from existing Risk fix
- Administration > Sys Config > Staff Release: Implement another rule to only allow release outside of own provider
- Institutions > Dashboards : Discrepancies in the total number between two students graphs fix
- Translations : Labels are not translated fix
- Report Cards > Comments: Increase comment box height, Change comment input field into text area to support multi-line comment
- Report Cards > Comments: Add "Display xx Records" to allow user to view more records in one page
- Institution > Staff > Career > Leave : new template to work with new leave creation format
- Institutions > Academic > Textbook > Import: Textbook ID should autogenerated if user leave blank in Textbook ID column

### [3.43.8] - 2019-10-08
- Administration > Examinations : Make Education Subject mandatory
- Infrastructure : Start date : Added a Tooltip
- Directory > Import: Import validation should follow settings in System Configurations
- Reports > Institutions > Student Body Masses: To have select all institutions option
- Administration > System configuration > Institution > Shifts : Allow adding of more than 4 shifts
- Attendance & Absent > Export Report > Missing Staff records
- Performance > Outcome/Competency: Increase overall comment box to fit 5 lines of text
- Institution > Students > Promote/Graduate : Notification Message 
- Institutions > Attendance > Students : Export
- Administration > Performance > Assessment > Assessment periods > 404 error when updating assessment period fix
- Performance > Assessments: Only display Enrolled/Promoted/Graduated students
- Performance > Outcomes > Export: Promoted student is not in the excel fix
- Reports > Survey: All Institutions > Only show Institutions that are covered within the Institution Type
- Institutions > Attendance > Student : Dashboard update

### [3.43.7] - 2019-10-09
- Institution > Student > Add Student. Mismatched OpenEMIS ID and username assigned to the students in the system.
- Transferred status should override Enrolled status
- Institutions > Students > Import : Incorrect error message during student import
- Administration > Examinations > Exam Centre : Fax should not be a mandatory criteria when creating an exam centre
- Institution > Students > Pending Transfer Out: Create a transfer record in sending Institution when receiving Institution initiate a transfer
- Institution > Attendance > Staff: Remove time in and time out
- Institution > Attendance > Student/Staff: Order Name by Alphabetical Order
- Institution > Attendance > Staff : export feature for Staff attendance
- Profiles > Scholarship > Add: User should not be able to apply to a closed scholarship
- Institutions > Attendance > Staff Attendance: Attendance marking to be disabled for that user if user has a full day leave
- Administration > Survey > Questions: Tooltips

### [3.43.5] - 2019-09-18
- Bug fix on Administration > System Setup > Field Options > Staff Position Titles > Disable Force Delete when a record has other information linked
- Bug Fix on System Configurations > Student Settings: Increase Maximum Students Per Class/Subjects to 200
- Bug Fix on Administration > System Setup > Localization > Translations: added the following translations for the Institutions > Student > Add page warning labels
- Bug Fix on Institutions > Students > Promote: Student should remain 'Enrolled' until Student Promoted Effective Date
- Bug Fix on Institutions > Risks : System displays Generated On/By and updates Status once done
- Bug Fix on Institutions > Staff > Add : Staff Transfer Workflow

### [3.43.4] - 2019-07-31
- Bug fix on Institutions > Performance > Assessments page loading speed
- Bug fix on Institutions > Performance > Assessments page to allow Staff that has the right access to edit 
- Bug fix to split the configurations for Special Needs Referral reasons and Special Needs Assessments inn Special Needs feature 
- Bug fix to enable viewing of side panel in smaller screens in Institutions > Attendance feature
- Bug fix on identity Type not appearing in User > Overview page

### [3.43.3] - 2019-06-21
- Bug fix on bulk users import in Directories > Import page
- Bug fix on placeholder for student's next class in Institution > Report Cards

### [3.43.2] - 2019-06-13
- Bug fix on Administration > Examinations > Exam Centres
- Bug fix on Institutions > Students > Promotions Page, to show "next class" options for graduated students if institution offer the programmes

### [3.43.1] - 2019-04-01
- Bug fix on Institution > Students > Export

### [3.43.0] - 2018-12-20
- Developed Configuration option for default school landing page in Administration > System configuration > Institutions
- Developed Import template to link Guardian to Students in Institution > Student > Import
- Developed feature to integrate user creation in Moodle in Administration module
- Developed feature to generate student report in PDF in Institution > Performance > Assessments
- Implemented Contacts column in Import template in Directory > Import
- Implemented placeholder to display subjects students will be taking in the next Academic period in Report Card module
- Bug fix on Student's effective withdrawal date

### [3.41.1] - 2018-11-23
- Implemented feature to display Date of Birth and Institution fields to Directory search results
- Implemented feature to calculate Overall Average & Total Marks based on Report Card Template Start/End Date
- Implemented feature for users to access Student's Institution when navigating from Directory > Students > Academic pages
- Implemented feature for users to access Guardians' Information when navigating from Institutions > Students > Guardian pages 
- Bug fix on Institutions > Performance > Assessments > Report page
- Bug fix on Administration > Security > Roles > Permissions page
- Bug fix on Scholarship > Application page
- Bug fix on Institutions > Performance > Outcomes > Import page

### [3.41.0] - 2018-11-14
- Implemented a feature to pre-populate Next Class
- Re-developed Outcomes Import template
- Re-developed Staff attendance feature
- Implemented auto-assign to Scholarship Applicant at Open Status
- Bug fix on institutions > Infrastructures
- Bug fix on Institutions > Students > Promotions
- Bug fix on Institutions > Students > Academic > Programmes

### [3.40.0] - 2018-11-02
- Redeveloped Student Attendance feature
- Implemented single day attendance record for Student attendance
- Bug fix on Search bar in Institution > Attendance > Students page

### [3.38.0] - 2018-10-30
- Developed feature to allow user to set Longitude and Latitude to mandatory in Administration > System Setup > System Config
- Developed export feature for Institution > Performance > Outcome
- Implemented OpenEMIS ID and User's default identity in Reports > Staff/Students > Contacts Report
- Bug fix on report card generation process

### [3.37.0] - 2018-10-19
- Developed Demographics feature in Users > General > Demographics tab
- Developed Scholarship Award Disbursement Alert in Administration > Communications > Alert Rules
- Implemented ability to bulk update Student Pending Admission status in Institutions > Students > Pending Admission filter
- Implemented ability to access Guardian's information from Institutions > Students > Guardian
- Implemented comments field for Reassign action in all workflow-enabled feature
- Implemented Inclusive Education Visits feature in Institutions > Students > Visits

### [3.36.0] - 2018-09-28
- Developed Inclusive Education (Special Needs) feature in Profiles/Institutions/Directory > Special Needs
- Implemented a delete button to delete all Survey data in Institution > Survey
- Implemented Report Queue in Institutions > Report Card > Status page
- Bug fix on error 404 in Institutions > Staff > Export
- Bug fix on missing data when saving tables in Institutions > Surveys

### [3.35.0] - 2018-09-14
- Developed Scholarship deadline alert feature in Administration > Notification > Alert page
- Implemented Academic Period and Financial Assistance type filter in Reports > Scholarships > Recipient Payment Structures page
- Bug fix on Identity type in Directory > General > Overview page

### [3.34.0] - 2018-09-07
- Developed User Default Identity Report in Reports > Directory 
- Developed Staff Appraisal calculated fields in Administration > Appraisals > Scores
- Implemented additional column called Nationality in Report > Institution > Staff (Assigned) report
- Implemented default filters in Institutions > Cases
- Bug fix on Institutions > Survey Rules during x form generation for OpenEMIS Survey
- Bug fix on ability to save records in Institutions > Performance > Outcomes 

### [3.33.1] - 2018-09-07
- Bug fix on ability to save records in Institution Survey table question type
- Bug fix on 404 error when Institution Survey rules answer was changed
- Bug fix on Institution Survey when Dependent question disappears 

### [3.33.0] - 2018-09-03
- Developed changes to Class Attendance Marked Report in Reports > Institution > Class Attendance Marked
- Developed post event rule for Secondary Teacher and Principal in Administration > Workflow > Rules
- Developed additional Financial Assistance type (Full scholarship, Partial scholarship, Grant, Distance Learning)
- Developed option to configure Scholarship Institution Choice in Administration > Scholarship > Applications > Institution Choices
- Developed feature to export Scholarships > Recipients > Payment Structures
- Introduced Annual Award Amount to Scholarships > Recipients > Payment Structures

### [3.32.3] - 2018-08-23
- Developed a feature to email all students their report card in Institutions > Report Card > Status
- Added Partial Scholarships and Grants to Scholarship module in Administration > Scholarships
- Added Scholarships Disbursement (Detailed) and Scholarship Enrollment reports in Reports module
- Developed a feature to retrieve Institution image through API

### [3.32.2] - 2018-08-13
- Bug fix on deleting rows and columns for table question type in Survey module

### [3.32.0] - 2018-08-03
- Developed School Feeder feature in Institutions Module
- Developed function to save class for next academic period in Institution > Students > Promotions page
- Developed feature to email student report card in Institution > Report Card

### [3.31.0] - 2018-07-20
- Developed student pending admission API
- Developed Potential Wrong Birthdates in Reports > Data Quality 
- Developed function to import height and weight for multiple students

### [3.30.2] - 2018-07-13
- Developed additional placeholders in Student Report Card

### [3.30.1] - 2018-07-05
- Added Started On and Completed On in Institutions > Report Cards

### [3.30.0] - 2018-07-02
- Developed audit reports via feature
- Implemented status column in Institution > Students > Import feature
- Change date format in Audit Report to yyyy-mm-dd to enable sorting

### [3.30.0] - 2018-07-02
- Developed audit reports via feature
- Implemented status column in Institution > Students > Import feature
- Change date format in Audit Report to yyyy-mm-dd to enable sorting

### [3.29.0] - 2018-06-22
- Data patch on Positions feature
- Develop Student Attendance Summary Report
- Develop Workflow Report
- Develop OpenEMIS Committees feature
- Develop ability to add multiple attachments to Students/Staff behaviour feature

### [3.28.1] - 2018-06-20
- Rename breadcrumbs and headers to the original name under Report module 

### [3.28.0] - 2018-06-14
- Rename Scholarships sub-menu in Administration > Scholarships > Details
- Added date range to Audit Login report
- Added "Forgot Password" and "Forgot Username" feature 
- Develop student capacity per class
- Develop Workflow Rules event in Administration > Workflows > Rules
- Develop Assets feature in Institutions > Assets

### [3.27.2] - 2018-06-11
- Added new labels to Administration > Translations
- Changed colours for Institution > Dashboard charts

### [3.27.1] - 2018-06-06
- Optimized the generation of Student Reports Card

### [3.27.0] - 2018-06-04
- Developed Recipients feature under Administration > Scholarships
- Removed the Title field in Staff > Career > Appraisal
- Added additional filters and columns to Institution > Cases
- Added Date of Birth to Report > Institutions > Student 
- Developed import feature for Institutions > Staff > Positions
- Developed import feature for Institutions > Positions

### [3.26.1] - 2018-05-25
- Created Deputy Principal system role in Administration > Security > Role

### [3.26.0] - 2018-05-18
- Developed Scholarship feature under Profile and Administration
- Implemented import feature for Staff Leave under Staff > Career > Leave
- Added Nationality and Identity Type fields when adding a new Guardian under Students > Guardian
- Fixed a bug where the Assignee is Unassigned upon creation of Cases under Institution > Cases

### [3.25.0] - 2018-04-20
- Added Column sorting to Administration > Education Structure > Grade Subjects
- Change height metric from Metres to Centimetres in Health > Body Mass feature
- Implemented rule for staff transfer in Administration > System configuration
- Implemented workflow for Staff Appraisal feature in Staff > Career > Appraisals
- Implemented score number in Staff Appraisals feature in Staff > Career > Appraisals
- Implemented Student limit per class and subject in Administration > System Configuration

### [3.24.3] - 2018-04-20
- Implemented "Note" in Administration > Survey > Forms

### [3.24.0] - 2018-04-20
- Input type validation has been added for Table field type under Administration > Survey > Questions
- Implemented links between Staff Position Titles and Staff Position Grades under Administration > Field Options > Staff Position Titles
- Implemented Gender for Guardian Relations under Administration > Field Options > Guardian Relations
- Health Insurances feature has been implemented under Institution > Student/Staff > Health
- Average and Total Marks columns have been added under Institutions > Report Cards > Comments
- Custom Filters field has been added under Administration > Survey > Forms

### [3.23.0] - 2018-04-06
- Implemented a non-mandatory field called 'Position' under Institutions > Students > Academic > Extracurriculars
- Updated placeholders for Competency sheets in the Report Card template
- Implemented import function in Institutions > Survey > Forms
- Developed 'Dropdown' field type under Administration > Appraisals > Criteria
- Implemented 'URL Validation' as a new Validation Rule for 'Text' field type under Administration > System Setup > Custom Field
- Replaced the map in Reports > Map from Google Maps to OpenStreetMap

### [3.22.0] - 2018-03-29
- Implemented Institutions search by Code and Name under Institutions > Advanced Search
- Implemented Placeholders for Total Marks & Average for each Academic Term in the Report Card template
- Implemented Outcome features in the Report Card template
- Added Positions with Staff report under Reports > Institutions > Positions
- Added Description field under Institutions > Survey > Forms
- Image file will now be displayed as thumbnail for "File" field type under Administration > System Setup > Custom Field

### [3.21.0] - 2018-03-16
- Developed Student Attendance Report to see classes that have not been marked
- Default attendance is shown as not marked now
- Enabled multiple contact details under Institutions > General > Contacts
- Added Reports > Institutions > Cases - Student Attendances report
- Updated the format for Institution > Performance > Outcomes - Import template

### [3.20.0] - 2018-03-02
- Implemented Staff Appraisals feature enhancements
- Implemented security management API
- Fixed a bug where pagination does not retain the selected value

### [3.19.0] - 2018-02-23
- Implemented customisable workflow for Student Transfers and Admissions
- Marks below "Pass Mark" will now be displayed in red

### [3.18.0] - 2018-02-02
- Identity Number, Identity Type, and Nationality fields have been added for Guardian and Others user types
- Fixed a bug where some courses are not displayed in Institutions > Staff > Training
- Fixed a 404 error when performing individual promotion

### [3.17.0] - 2018-01-26
- The system allows multiple classes to share the same subject now
- A new Student Attendances workflow rule (Absentee Intervention) has been added

### [3.16.0] - 2018-01-19
- Implemented customisable workflow for Student Dropouts
- Renamed Indexes to Risks

### [3.15.0] - 2018-01-05
- Implemented Learning Outcomes in Institutions > Performance

### [3.14.1] - 2017-12-18
- Bug fix on 404 errors in Administration > Training > Session
- Bug fix on SSO redirect URL
- Bug fix on Institution > Add staff button greyed out
- Bug fix on approving Pending Admission for Transferred students from an Institution

### [3.14.0] - 2017-12-14
- Implemented Adaptation feature in Administration > System Setup > System configuration > Themes page
- Bug fix on 404 errors in Administration > System Setup > Field Options - Employment Types
- Bug fix on selecting a position in Institution > Add staff page

### [3.13.0] - 2017-12-08
- Implemented Institutions > Calendar feature
- Implemented Institutions > WASH Feature
- Implemented Employments Feature
- Implemented ability to add more languages Administration > Localization > Languages feature
- Added Bandwidth to Utilities feature
- Added Count number of students in Institutions > Classes view page
- Bug fixes on 404 errors in Administration > Delete Users
- Bug fixes on 404 errors in Institutions > Report Cards
- Bug fix on slow load in Institutions > Competencies

### [3.12.0] - 2017-11-24
- Bug fixes on 404 errors

### [3.11.0] - 2017-11-16
- Implemented customisable workflow for Staff Transfer.
- Staff Transfer can now be triggered by both receiving and sending Schools.
- System now allows editing on Staff start dates. 
- Bug fixes (Student Report Card, Competency, Health - Body Mass)

### [3.10.15] - 2017-10-27
- User can now generate report of students from all programmes in Reports > Institution > Students
- Implemented export feature in Institution > Positions page

### [3.10.14] - 2017-10-23
- Implemented Transport feature in Institution module

### [3.10.13] - 2017-10-13
- Implemented Projects feature in Institutions > Infrastructure module 
- Implemented Needs feature in Institutions > Infrastructure module
- Implemented WASH feature in Institutions module
- Implemented Utilities feature in Institutions module 
- Implemented Area to Administration > Training > Sessions	

### [3.10.12] - 2017-10-06
- Implemented export feature in Institution > Positions page

### [3.10.11.3] - 2017-09-29
- Enhance the system performance during loading of Institution/Directory pages

### [3.10.11] - 2017-09-15
- Custom reports will generate based on User's area access
- System automatically enrols student if User that has permission to approve pending enrolments add those students into the school
- Implemented Textbook import function in Administration > Textbooks

### [3.10.10] - 2017-08-28
- System allows users to record student's Height and Weight in Students > Health > Body Mass page
- Added Comments field to Students Competencies in Institutions > Competencies > Items page
- System allows adding of Institution logo to Institutions > Overview page
- System allows a Secondary Home Room Teacher to be assigned to a class in Institution > Academic > Classes page

### [3.10.9] - 2017-08-16
- Allow for both specialisations and subjects in Staff > Professional Development > Qualifications page

### [3.10.8] - 2017-07-27
- Implemented Counselor Feature in Institution > Students > Counselling
- Upon generating a report in the Report module, system now includes filter selection in report name

### [3.10.7] - 2017-07-14
- Implemented configuration item to toggle whether the system should automatically add students into all subjects
- Implemented Staff Transfer report in Reports > Institutions > Staff Transfer

### [3.10.6] - 2017-07-07
- Implemented validation for Programme Code in Administration > Education Structure > Programmes page
- In Institutions > Attendance page, system will now count user as present when they are flagged as late
- Added "Field of Study" to Staff > Qualifications page

### [3.10.5] - 2017-06-30
- Implemented new reports module
- Implemented the ability for user to login using different IDP
- Added Report for Training Applications

### [3.10.4] - 2017-06-23
- Allows tabbing to next cell when entering Institution > Assessment results
- System now allows user to easily access their own Profile from left navigation menu

### [3.10.3] - 2017-06-20
- System Setup > Education Structure > Grade Subjects : Credit Hours can be entered in decimal form
- Username/Password is now mandatory when adding new user
- Included Area Education Name/Code and Area Administrative Name/Code in all Reports
- Implement tree hierarchy for Area Administrative/Education dropdown lists

### [3.10.2] - 2017-06-13
- Administration > Training : System allow users to import Trainees using their identity
- Add additional columns to Institution Staff Report (Sector, Provider, Position Title, All Identities)
- Add additional fields to Staff > Training Needs (Competency, Standard, Sub Standard and Reason)
- Ability to filter list of Students by Grade, Status and Gender in Institution > Classes
- Implemented Education Stages for Education Grades that requires grouping in Administration > Education Structure

### [3.10.1] - 2017-06-06
- Implemented Student Report card feature

### [3.9.14.1] - 2017-06-05
- System now displays the total mark for each Academic Term
- In Institution > Assessments, System will notify users when student's marks are not saved successfully
- Added an Academic Term filter to Institution > Assessments feature
- In Institution > Assessments, System locks the columns that contain students information for easier data entry.

### [3.9.14] - 2017-05-30
- Added an Export function to Institution > Assessments to only show marks based on user's permission
- Added Report for Training Applications
- User is now able to Import/Export Staff Salaries in Staff > Finance > Salaries
- In Institution > Add Staff page, System displays Position Grades in the Position list
- Added Nationality column in Administration > Examinations > Students > Registered/Not Registered
- System now allows user to sort list of students/staff by name

### [3.9.13] - 2017-05-17
- Implemented freezing of header and column panes in Institution > Competencies edit page for easier transaction

### [3.9.12] - 2017-05-08
- Implemented decimal type for custom fields
- Redevelop add multiple students to classes and subjects page

### [3.9.11] - 2017-04-25
- Implemented alerts for Training Credits Hours that does not fulfil required amount in Staff > Training > Courses tab
- Added a year filter for Reports > Institution with no Students
- Added Multi-grade column in Institution > Academic > Classes page
- Allows user to link specialisations to subjects in Staff > Professional Development > Qualifications page

### [3.9.9] - 2017-04-12
- Implemented Case management feature
- New Behaviour records will have to go through a workflow
- Implemented Staff Behaviour Report
- Implemented page to configure alert threshold for Staff leave, Staff licenses and Staff employment

### [3.9.8] - 2017-03-31
- Implemented Staff Professional Development Report

### [3.9.7] - 2017-03-24
- System now allows user to attach files to Staff Employment records
- Implemented Staff Salary Report in Reports > Staff > Salaries
- Implemented Staff Employment report in Reports > Staff > Employment
- System now allows user to set category(Major, Minor) to each Behaviour record
- Implemented a Staff Leave report in Reports > Institutions > Staff Leave
- System will send out email alert once user is Assigned to a workflow
- Implemented Staff License report in Reports > Staff > License
- Implemented security in User > General > Attachment tab

### [3.9.6] - 2017-03-20
- System will only allow linking of Classrooms to a Subject
- Included more information for Transfer/Dropout Student Reports
- System allows user to configure validation on Areas when creating/editing an Institution
- Students Nationality is included in Reports > Institution > Student Reports
- System usage reports for Staff is implemented in Reports > Staff > System Usage Reports

### [3.9.5] - 2017-03-10
- Applying Licenses for Staff has to go through a workflow
- Additional fields added for Staff Licenses

### [3.9.4] - 2017-03-01
- Implemented Out of School Children feature
- Added link to view changelog in Updates page
- Users can view allocated textbooks from the Students profile

### [3.9.3] - 2017-02-17
- System now restricts users to only view Reports that is generated by themselves
- System replaces the term "Dropout" with "Withdraw"
- System now allows user to view Student Examination Results from Institution module
- System now allows user to view Student Examination Results from Student's profile

### [3.9.2] - 2017-02-15
- Implemented Alerts feature

### [3.9.1] - 2017-02-07
- Implemented Student Competency Based Performance module

### [3.8.8] - 2017-02-02
- System now displays users who generated the report
- System now sorts report by date
- Institutions > Subjects : Users can filter subject list by classes based on their given permission

### [3.8.7] - 2017-01-20
- Institutions > Position : System now correctly displays list of current and past staffs

### [3.8.6] - 2017-01-16
- There is a wizard now when user tries to add Staff to an Institution

### [3.8.5] - 2017-01-06
- System allows user to search for Textbook name
- Implemented Institution and Grade filter in Students > Academic > Subjects page

### [3.8.4] - 2017-01-04
- System allows user to add Exam items manually
- System allows user to link an Exam items to an existing Subject
- Implemented version release management and approval feature

### [3.8.3] - 2016-12-23
- Implemented feature to allow user to create customised report in excel format in Institution > Student Results module

### [3.8.2] - 2016-12-16
- Added Education Grade column in Institution Staff Reports
- Implemented Import for Examination rooms
- Added Institution Code, Grade and Area in Institution Class Reports
- System no longer requires classes and teachers to be mandatory for School Visits

### [3.8.1] - 2016-12-05
- Added Textbook Import feature
- Added Textbook Report feature
- Implemented a new option called "Time" for Grading Type in Assessment module
- Implemented Textbook management module

### [3.7.5] - 2016-11-25
- System now allows additional products to be added to the application switcher list

### [3.7.4] - 2016-11-21
- Users can add classrooms to exam centers
- Users can assign invigilators to exam centers
- User is able to enter the student exam registration number or allow system to auto generate it
- System allows user to manage student's examination results

### [3.7.2] - 2016-11-10
- Directory page will show Advanced Search by default
- System allows user to search for all users regardless of user's permission
- System allows Institutions to request visits
- Staff > Professional Development > Appraisal Tab : Introduced an Appraisal feature
- System allows user to apply for training courses
- Admin is able to manage training course applicants

### [3.7.1.1] - 2016-10-26
- Introduced individual student promote/repeat feature that allows promote/repeat within the same year
- Institution > Student list will show enrolled students by default
- User is now able to perform Undo action on dropout and transferred students

### [3.7.1] - 2016-10-25
- There is a wizard now when user tries to add student workflow
- Adding students to an Institution will trigger Pending Admission workflow
- Student graphs are removed in Dashboard for Non-Academic Institution
- Staff Type (Full Time/Part Time) column added in Staff > Position Page
- System now allows Institution to withdraw Transfer Requests
- System only allows transferring of students between two institutions
- Introduced individual student promote/repeat feature that allows promote/repeat within the same year
- There is a new field called Assignee when user tries to submit workflow items
- System allows user to connect to an external database to add students to an Institution

### [3.6.7] - 2016-10-14
- The date and time in reports are fixed
- System allows user to search for Institution by Area in Student Transfer page

### [3.6.6] - 2016-10-07
- System splits the permission to view Salary list page and Salary Details page
- System now allows user to search accounts from different Identity types in Advanced Search option
- System now allows user to search Institutions that offers selected Education Grades in Advanced Search option

### [3.6.5] - 2016-10-03
- Institution contacts section is now moved from Overview page to Contacts page
- System now allows users to create Non-Academic Institutions

### [3.6.4] - 2016-09-23
- Introduced Examinations feature
- Institution Sector is now linked to Institution Provider

### [3.6.3] - 2016-09-13
- Users can now switch in between different OpenEMIS products while still logged in
- Users should be able to see the default identity number on Student/Staff overview page
- Out of School Student Report will include the student's default identity
- Users can update Areas via API

### [3.6.2] - 2016-08-31
- Occupier schools only have view access on Infrastructure of the Owner's School
- Infrastructure custom fields is now linked to Infrastructure Types instead of Levels
- You can now track changes done to Infrastructure Rooms at a Year level
- Assessment periods is now configurable in Assessment Periods tab
- Able to assign different grading type to an Education subject for an Assessment Period
- Assessment Reports is available on School and Class level
- Deleting an Academic Period will now delete all related information linked to that academic period

### [3.6.1] - 2016-08-24
- Added Shift type in Institution Overview page and is searchable in Advanced Search
- Rename This Institution and External Institution to Owner and Occupier
- Shift name changed to Shift option and is configurable in Field Options
- When adding student absence record, the start date and end date must be within the academic period
- System will only show available positions in Add staff page
- Student punctuality is based on classes shifts start time
- Staff punctuality is based on Institution's shifts start time
- Added a maximum limit of 1000 to Maximum Credits for Training Courses
- Fixed a bug on Survey Rules where checkboxes are not shown properly
- Fixed 404 error on certain pages

### [3.5.12] - 2016-08-03
- Fixed a bug that caused some Field Options not be sorted

### [3.5.11.2] - 2016-07-25
- Student out of school has been moved from Institution Reports to Student Reports
- All Institution Reports are now generated based on Area access of the user

### [3.5.11] - 2016-07-21
- Student and Staff Reports now include Institution Types
- Fixed a bug that prevented users from deleting Infrastructure records
- Fixed a bug that caused 404 error page when adding Staff Behaviour
- Fixed a bug that shows incorrect message to the user after deleting an institution
- Fixed a bug that caused the system to add un-selected subjects when adding new subjects
- Class field in Student Transfer Approval page is now an optional field
- Fixed a bug that removes Group Administrator when editing User Groups
- Added new field called Type in Comments feature
- Fixed a bug that creates 2 Enrolled records when performing Student Transfers
- Added new workflow event to delete the record when Cancel is clicked during Open status
- The number of credit hours in Training Courses should fetch the correct value from System Configuration now
- Security role names are now unique in the system

### [3.5.10] - 2016-07-12
- User must enter a valid end date when creating a new academic period now
- Fixed a bug that prevented user from viewing guardian profile
- Fixed a bug that caused 404 error page when accessing Students -> Fees after the student record was deleted
- Dropdown field type can now be set as mandatory in Survey setup
- Institution can only be deleted if there are no associated records linked to it (ex. students, classes, programmes)

### [3.5.9.3] - 2016-06-30
- Added new permissions for creating Student or Staff Profile

### [3.5.9] - 2016-06-22
- Fixed a bug that caused 404 error page when deleting a Specialisation in Field Options
- Fixed a bug that caused 404 error page when removing a user from a security group
- You can now select from a list of year options as graduate year when adding a staff qualification
- Fixed a bug that caused user not able to select the last day of the academic period when editing student academic information

### [3.5.8] - 2016-06-17
- Institutions Programmes cannot be deleted if there are students associated with it
- Users can now import staff into schools via Excel
- Fixed a bug that caused user not able to access Add Guardian Page when permission was given
- Fixed a bug that caused Homeroom teacher name not appearing in Institution -> Classes
- When generating a report, the Format is set to Excel as default
- Fixed a bug that caused workflow items not showing correctly in workbench

### [3.5.7] - 2016-06-13
- Fixed a bug that caused 404 error page in Staff Training page after the training course was deleted
- You can now transfer students from one grade to another grade
- Fixed a bug that caused the system to allow user to add classes to grades that are no longer active
- Fixed a bug that caused Students not able to be added to Class via Pending Admission workflow
- Fixed a bug that caused Training Session -> External Trainer not to be saved properly
- New Report - Staff Qualifications
- Users can now see the summary of student results in Student -> Academic -> Results
- New Report - Student Absences
- Students can only be added to schools with Academic Periods of Year level
- You can now find Institutions easily when performing Student Transfer
- In Institutions -> Students, only Homeroom teachers are allowed to edit their own students
- Fixed a bug that caused 404 error page when deleting an Area

### [3.5.6] - 2016-06-01
- Zero value can now be saved properly in Survey Forms
- Removing students from Classes now delete Results, Attendance, Behaviour data linked to that student properly
- New Feature - You can now configure Rules to hide/show survey questions
- Fixed a bug that caused 'Select All' checkboxes affecting disabled checkboxes
- Usernames should be at least 6 characters now
- Administrative Boundaries and Nationalities now use two different list instead of the same one
- Classes and Subjects can now be linked to Staff via Careers
- Fixed a bug that caused user created roles not able to access Permissions
- Fixed a bug that caused Arabic translation not working properly in Attendance report
- Staff FTE effective start date is now set as the End Date of the old position instead of the Start Date of the new position
- Fixed a bug that caused 404 error page when users access Directories
- Fixed a bug that caused date format to be different between Successful Records and Failed Records in Import
- Fixed a bug that caused users not able to select Academic Periods in Institutions -> Visits
- Fixed a bug that caused validation to happen on End-date while adding Memberships or Licenses
- Fixed a bug that caused users not able to save training needs
- Fixed a bug that caused Infrastructure code to be generated incorrectly
- Fixed a bug that caused 404 error when saving a workflow

### [3.5.5.2] - 2016-05-20
- Survey Reports will now be generated based on the user's security access
- New Feature - You can now configure Rules to hide/show survey questions
- New Feature - You can now configure survey questions to be repeated
- Fixed a bug that caused Students in Subjects to be duplicated
- Fixed a bug that caused Sunday not showing up in Attendance
- Staff Status are now translated properly
- Institution list is now ordered by code in Student Transfer
- Fixed a bug that caused 404 error page when user accessing Classes -> Edit
- Changing of position title on Institution -> Positions is no longer available after the position is created
- Fixed a bug that caused user to experience 502 bad gateway after login

### [3.5.5.1] - 2016-05-18
- Fixed a bug that caused the system to calculate using a wrong admission age when adding a student to institution

### [3.5.5] - 2016-05-17
- Added Difficulties to Special Needs
- Position Number cannot contain spaces now
- Fixed a bug that prevent the system from perform Student Repeat
- OAuth and SAML authentication via mobile can now be supported
- Deleting Institutions now deletes Staff Profile change requests properly
- Fixed 504 bad gateway issue when login by certain users
- Fixed a bug that caused Coordinate tooltip not to display properly
- Optimisation on database queries
- Fixed a bug that caused specific users not able to access newly created schools
- Fixed a bug that caused 404 error page when accessing Rubrics
- Added form validations to work with mobile app
- Fixed a bug that caused Programmes not able to save during Edit
- Class List now shows the Total number of Students
- Fixed a bug that caused 404 error page when user edits Institutions -> Subjects

### [3.5.4] - 2016-05-09
- Students can only be added to schools with academic period of Year level now
- Fixed a bug that caused Area Levels not displaying correct names
- Fixed a bug that caused 404 error page when access Workflow Statuses
- Fixed a bug that caused 404 error page when trying to add a new workflow
- Add attachments now retain the original file name
- Fixed a bug that caused additional 's' character in breadcrumb when accessing in Arabic
- Added a new Survey question type - Coordinates
- Added new Survey question type - File

### [3.5.3] - 2016-05-05
- Fixed a bug that caused 404 error when import a survey with date/time questions
- Fixed a bug that caused 404 error page when Change in FTE is selected in Staff Profile
- Added a class filter to retrieve student list by class in Promote/Transfer/Undo pages
- Fixed a bug that cause 404 error when deleting students from institutions
- Fixed a bug that allows Students to be enrolled in two different school at the same time
- Fixed a bug that cause 404 error when saving students in class
- Fixed a bug that cause 404 error page when approving a Transfer request when a Promoted/Graduate student

### [3.5.2] - 2016-04-25
- Added Weights to Assessment Items and Assessment Periods for calculating results
- Improved UI on Results data entry
- Position workflow items will now appear on workbench
- Fixed a bug that caused surveys not showing in workbench for school principal
- Fixed a bug that caused 404 error in Classes -> Add when an academic period with no available grades is selected
- Fixed a bug that prevent user from creating new students in institution

### [3.5.1] - 2016-04-18
- Attachment is now an optional field in Staff Qualifications
- Added Position Type to Staff reports
- Fixed a bug that caused System Configurations not showing all items in arabic language
- Displaying content in Arabic language now uses a larger font size for easier readability
- Implemented Staff Change in Assignment Workflow and Staff Transfer Workflow

### [3.4.18] - 2016-03-31
- Fixed a bug on Import that caused the system not able to import students properly
- Institution Positions can now be identified as a Homeroom position. Only Staff with Homeroom position will be displayed during creation of Class
- Fixed a bug where workflow actions not appearing for the configured workflow roles
- Fixed a bug that caused Nationality and Identity not saved properly when creating a new Student record
- In Institutions -> Staff list, the position filter now displays the position titles instead of all positions in the institution
- Fixed a bug that caused 404 error page when adding an Absence record for Staff in an Institution
- The system will generate codes automatically when adding new infrastructure
- Fixed translations on Attendance
- Name column in Institution -> Staff list can now be sorted
- Added Class as mandatory field in Transfer Approval page
- Fixed a bug that caused user created roles in user groups not displaying

### [3.4.17.2] - 2016-03-28
- Compilation of Translation files is now done automatically by the system whenever translations are added or modified
- Fixed a bug that caused user able to link a position title to a security role that is not set as visible
- Fixed a bug that caused edit and delete not functioning properly on Institution list page
- Subject code will now be shown together with subject names in Qualification Specialisation
- Fixed a bug that caused 404 error page when performing search while navigating on other list page
- Fixed a bug where '-- Select --' option appearing unnecessarily in multiple options select box
- Username can only be modified by Administrator now
- The system now displays only available positions when adding staff to schools
- The name of the Role will now be displayed as part of the header while editing permission for a specific role
- Fixed a bug that caused users in user groups not able to create institutions in their designated areas

### [3.4.17] - 2016-03-17
- Fixed a bug that caused the user not able to upload image properly
- Student Admission age calculation now uses the year value from academic period instead of the current year
- Gender is now properly translated
- Accessing Institutions features will now check for permissions of the correct role that is assigned to that user for that selected institution
- Added Advanced Search for Student and Staff in Institutions
- Fixed a bug that caused the user not able to upload image properly
- Survey reports now include "Not Completed" surveys correctly
- Fixed a bug that caused positions not showing up when accessed by users in user groups

### [3.4.16] - 2016-03-10
- Fixed a bug that caused field options default value not selected, also added a '-- Select --' option if no default value is set
- Added Class names to Student Report in Institutions
- Added description field for Workflow Actions
- Add new Absence Type - Late
- Fixed a bug that caused 404 error page when access Maps
- Area Administrative and Area Education is now properly translated
- Fixed a bug on Institutions -> Students -> Add that caused incorrect calculation of admission age
- Fixed a bug that caused out of memory issue when accessing classes without a valid programme set in the school

### [3.4.15] - 2016-03-02
- Survey Table type questions will now be displayed in Reports
- Fixed a bug that caused loading animation to appear on the wrong position
- Fixed a bug that display wrong validation message when importing students to schools
- Fixed a bug that caused 404 error page when approving Dropout requests
- New API to query students by Identity type and number

### [3.4.14] - 2016-02-22
- Users can now import trainees to Training Sessions using excel spreadsheet
- Fixed a bug that caused Staff Career tabs not navigating to the correct page
- When accessing Attendance, date will always default to current week and day now
- Fixed a bug that caused search not working properly in Attendance
- Added hyperlinks to OpenEMIS ID/Name field in various pages to link to user profile
- Fixed a bug that caused student import to class successfully when using a class code that is not in the same academic period
- Implemented the link between Qualification Specializations and Education Subjects
- Fixed a bug that caused sorting to refresh advanced search results
- Fixed a bug that caused 404 error page when access Administration -> Administrative Boundaries

### [3.4.13] - 2016-02-15
- Class column in Institutions -> Students can be sortable now
- The system does not allow users to create shifts with overlapped timing now
- Improved on Shifts list page to display shifts used by other schools
- Reports -> Maps permission is now available
- Positions are searchable by Position titles now, titles and grades are sortable now
- Fixed a bug that caused principal accounts not able to see the areas in Institution -> edit mode
- Added SAML2 support for Single Sign On
- Fixed a bug that caused the breadcrumb home icon not working properly Actions
- Implemented customised workflow for Positions
- The system does not allow new student profile to be created if the student age does not fall within the allowed age range
- Infrastructures can be added as hierarchy now

### [3.4.12] - 2016-02-05
- Fixed a bug that caused student data not removed completely when deleting a student from a school
- Fixed a bug that caused school name and status not displaying the correct value in Directories
- Fixed a bug that caused Add buttons in Salaries to behave like Save button (only happens in Chrome browser)
- Fixed a permission issue that caused user not able to access Directories -> Classes/Subjects
- Fixed a bug that caused 404 error page when trying to access Field Options -> Position Titles
- Position Types (Teaching/Non-Teaching) is now linked to Position Titles instead of Institution Positions
- Improved on the validation error messages when importing data via excel spreadsheet
- Added Google Authentication support
- The system will not allow delete operations on Class if students still exists in the class
- Fixed a number of CSS issues

### [3.4.11] - 2016-01-29
- Fixed a bug that caused removing last student from class not to be deleted
- Fixed a bug that caused custom fields not appearing in Institutions
- Fixed a bug that caused Roles with All Classes and All Subjects permissions not able to see students in Results module
- Fixed a bug that caused Roles with Promote/Graduate permissions not able to see Promote/Graduate buttons
- Added Dropout and Transfer Reasons will be displayed when accessing Institutions -> Students -> Academic -> Programmes
- Added names, contacts, identities, positions to Advanced Search
- The system will auto generate position numbers based on the school code + a set of random numbers

### [3.4.10] - 2016-01-20
- Fixed a bug that caused 404 error page when Promoting students but no students are selected
- Added Search in Student Admission Page (Institutions -> Students -> <Select Pending Admission>)
- Deleting an institution will now remove all students records properly
- When adding student to school, the student age is calculated by year only (previously it is determined by month and year)
- Fixed other UI related issues
- Added Student Out of School Report
- Fixed a bug that caused records not appearing after added by users with specific roles
- Improved UI of System Setup -> Assessments
- Transfer and Dropout button now appears in Student -> Overview (Only for Enrolled students)

### [3.4.9] - 2016-01-15
- Fixed bugs related to date showing in Arabic language
- Fixed a bug that prompt user to repair excel worksheet after downloading
- Fixed a bug that caused student report progress bar to always stay at 0%
- Fixed a bug that caused 404 error page when importing students to school
- Added Staff absence report
- Added validation rule to prevent user from adding spaces when changing passwords
- Added Student Teacher ratio report and Student Class ratio report under Reports -> Institutions
- Improved UI when entering data for Institutions -> Visits
- Improved styles/formats for import templates, merged all references excel sheets into one sheet called References

### [3.4.8] - 2016-01-14
- Added new feature to Undo a student status. This feature can be accessible in Institutions -> Students -> Undo
- Fixed a bug that caused classes and subjects information not removed when the student is removed from the grade in a school
- Fixed a bug that caused 404 error page when accessing Student Behaviors

### [3.4.7] - 2016-01-11
- Enabled the Health module for Users
- Administrative Boundaries can now be deleted and reassociate with another record
- Fixed a bug that caused permissions (All Classes, My Classes) not working correctly
- Added Area codes to Institution Reports
- Added Map under Reports to show the location of all Institutions with a valid longitude and latitude
- Fixed a bug that caused a repair popup prompt to appear when downloading reports
- During promotion/graduation, user will be able to review the changes in a confirmation page before proceeding with the actual operation

### [3.4.6] - 2016-01-07
- Fixed a bug that caused Institution column in Directory for Staff not displaying any information
- Fixed a bug that caused Institution Listing to display same school in every page for a non-admin user
- Mini dashboards are now reflecting the correct values in charts when user searches or selected options from the filters
- Staff and Student reports are showing complete information now
- After importing records, there is a 'Download Successful Records' button available for the users

### [3.4.5] - 2016-01-05
- Fixed a bug that caused 404 error page when saving area administrative in institutions
- Fixed a bug that caused user not able to see the roles when adding users into groups
- When performing bulk transfer on students, students with Enrolled status will not be included in the list
- Fixed a bug that caused assessments not showing newly added subjects in grades
- Modified the shifts UI to hide Location field when This school is selected
- Reports will now show the correct language

### [3.4.4] - 2015-12-31
- Added new feature to import students in classes
- Fixed a bug that caused duplicate records when editing Training Courses
- Fixed a bug that displays multiple records when user is creating multi-grade classes

### [3.4.3] - 2015-12-30
- Fixed a bug that caused 404 page when adding users to groups
- Start Date of Student Transfer is defaulted to current date now
- Added Assessment report in Institutions

### [3.4.2] - 2015-12-24
- Fixed a bug that caused an error while deleting staff records from institutions
- Added new feature to allow user to import students into institutions
- Fixed a bug that caused security roles not ordered correctly
- Fixed a bug that caused 404 error page when importing institutions
- Added new field called Network Connectivity in Institutions
- Fixed a bug that prevent user from entering 0 as value on Student admission age plus/minus
- Added new permissions for Import features
- Added two new reports in Institutions for generating Students and Staff records

### [3.4.1] - 2015-12-24
- Reorganised navigations to move existing pages into tabbed view
- Added new navigation called Directory to access user's information

### [3.3.10] - 2015-12-22
- Fixed a bug that caused different grades' admission age not to be updated based on configured value

### [3.3.9] - 2015-12-16
- Fixed a bug that caused rubrics not able to save or submit
- Adding Identities now checks for unique of the same identity type
- Added new report, Potential Duplicates
- Added new feature to import Attendance data

### [3.3.8] - 2015-12-15
- Fixed permissions on Attendance and Survey Reports
- Added delete function for Workflows

### [3.3.7] - 2015-12-08
- Added new feature Survey Import to allow users to use excel spreadsheet to import survey answers
- Fixed a bug that caused user not able to save Education Subjects in Education Grades
- Enabled Staff -> Needs and Staff -> Achievements
- Institutions add/edit page will only show the main country's areas in the Area Administrative field now

### [3.3.6] - 2015-12-02
- Fixed a couple of bugs related to Accounts

### [3.3.5] - 2015-11-27
- Fixed a bug that caused dates to save as 01-01-1970 when language is set to Arabic
- Staff leave days are now auto-calculated based on start and end date
- Security -> Users will show usernames now
- Fixed a bug that caused next programmes not to be saved
- Fixed a bug that shows 404 error when user click on Subjects link in Students -> Subjects

### [3.3.4] - 2015-11-20
- Added Audit report to show all users and their last login
- Added Reports to show institutions with no student and institutions with no staffs
- Added new feature to allow users to import attendance data via excel

### [3.3.3] - 2015-11-17
- Fixed minor UI issues

### [3.3.2] - 2015-11-12
- Fixed a bug that caused 404 error page in Students -> Results
- Fixed warning messages on rubrics and student guardians when debug is turned on
- Fixed a bug that staff custom fields not working properly

### [3.3.1] - 2015-11-09
- Profession Development Tracking is now available under Administrations -> Trainings
- Fixed a bug on Survey type - Student List
- Fixed a bug on Staff Attendance edit page

### [3.2.10] - 2015-11-05
- Fixed a bug that caused survey template not able to be downloaded on mobile
- Improved performance when loading students/staff list
- Survey Report status is now configurable via Administration -> Workflows -> Statuses

### [3.2.9] - 2015-11-02
- Preference link is now working properly, user can edit their personal information
- Fixed a bug that caused other users to modify another user's information

### [3.2.8] - 2015-10-29
- Added Institution name and ID in Student report
- Fixed a bug that caused wrong absence date to be saved in Arabic language

### [3.2.7] - 2015-10-26
- Fixed Rubrics Report
- Fixed some minor errors that appears when debug is turned on

### [3.2.6] - 2015-10-19
- Added workflows to institution's survey
- Added workflow statuses mapping so that customised statuses of survey can be mapped to workflow's steps for reporting purposes
