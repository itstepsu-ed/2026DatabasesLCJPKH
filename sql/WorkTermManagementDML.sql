-- Report: Show the number of positions associated with each employer

SELECT 
employer.company_name,
COUNT(offer.position_id) AS total_positions
FROM employer
LEFT JOIN offer
ON employer.employer_id = offer.employer_id
GROUP BY employer.employer_id, employer.company_name;

-- Report: Calculate the percentage of students who secured workterms

SELECT 
COUNT(*) AS total_students,
SUM(CASE WHEN workterm_status = TRUE THEN 1 ELSE 0 END) AS placed_students,
ROUND( 100.0 * SUM(CASE WHEN workterm_status = TRUE THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0), 2 )
AS percentage_placement_rate
FROM student;

-- Report: Calculate the percentage of workterms that have been completed

SELECT 
COUNT(*) AS total_workterms,
COUNT(grade) AS completed_workterms,
ROUND( 100.0 * COUNT(grade) / NULLIF(COUNT(*), 0), 2 ) AS percentage_completed_workterms
FROM workterm;

-- Report: Show the number of filled and unfilled positions

SELECT 
COUNT(*) AS total_positions,
SUM(CASE WHEN is_filled = TRUE THEN 1 ELSE 0 END) AS filled_positions,
SUM(CASE WHEN is_filled = FALSE THEN 1 ELSE 0 END) AS unfilled_positions
FROM positions;

-- Student-Facing Functional Requirements

-- View All Available Positions

SELECT DISTINCT p.position_id, p.Job_Title, p.Salary, p.Location, e.company_name
FROM positions p 
JOIN offer ON p.position_id = offer.position_id
JOIN employer e ON offer.employer_id = e.employer_id WHERE p.is_filled = FALSE AND p.status = 'Approved';

-- Allow the Student to View all the Positions in St. John's

SELECT DISTINCT p.position_id, p.Job_Title, p.Salary, p.Location, employer.company_name
FROM positions p
JOIN offer ON p.position_id = offer.position_id
JOIN employer ON offer.employer_id = employer.employer_id
WHERE p.Location = 'St. John''s' AND p.is_filled = FALSE AND p.status = 'Approved';

-- View Employers and Their Contact Info

SELECT DISTINCT e.company_name, e.email_address, e.phone_number, p.Job_Title, p.Location, p.Salary
FROM employer e 
JOIN offer o ON e.employer_id = o.employer_id
JOIN positions p ON o.position_id = p.position_id;

-- Allow Student to View Their Current and Past Work Terms

SELECT s.student_id, s.Student_name, s.gpa, w.workterm_id, w.start_date, w.end_date, w.grade
FROM student s
JOIN workterm w ON s.student_id = w.student_id WHERE s.student_id = 101;
-- Employer-Facing Functional Requirements

-- Register Company Profile
INSERT INTO employer (employer_id, company_name, email_address, phone_number) 
VALUES (100, 'Example', 'hr@example.com', '555-0199');

-- Submit a New Position Advertisement (Position + Offer link)
INSERT INTO positions (position_id, Salary, Location, Job_Title, co_op_coordinator_id)
VALUES (100, 50000, 'Example Rd. Exampletown', 'Example Expert', 1);

INSERT INTO offer (position_id, employer_id) 
VALUES (100, 1);

-- Review Applicants for a Specific Position
SELECT e.company_name, p.Job_Title, s.Student_name, s.gpa, a.application_Date
FROM employer e
JOIN offer o ON e.employer_id = o.employer_id
JOIN positions p ON o.position_id = p.position_id
JOIN apply_to a ON p.position_id = a.position_id
JOIN student s ON a.student_id = s.student_id
WHERE e.employer_id = 1;

-- Identify Successful Hires / Placements
SELECT e.company_name, s.Student_name, w.start_date, w.end_date, w.grade
FROM employer e
JOIN offer o ON e.employer_id = o.employer_id
JOIN positions p ON o.position_id = p.position_id
JOIN workterm w ON p.position_id = w.position_id
JOIN student s ON w.student_id = s.student_id
WHERE e.employer_id = 1;

-- Co-op Coordinator-Facing Functional Requirements

-- Approve or Reject Position Postings
UPDATE positions 
SET status = 'Approved' 
WHERE position_id = 1;

-- Maintain Student Records
UPDATE student 
SET gpa = 3.5
WHERE student_id = 101;

-- Maintain Student Work-Term Status

UPDATE student
SET workterm_status = TRUE
WHERE student_id = 101
AND EXISTS (
    SELECT 1 FROM workterm
    WHERE workterm.student_id = student.student_id
);

-- Track Student Work-Term Completion & Grades
SELECT s.student_id, s.Student_name, w.start_date, w.end_date, w.grade
FROM student s
JOIN workterm w ON s.student_id = w.student_id;

-- Manage Coordinator Supervision of Positions
SELECT p.position_id, p.Job_Title, c.name AS coordinator_name
FROM positions p
JOIN co_op_coordinator c ON p.co_op_coordinator_id = c.co_op_coordinator_id
WHERE c.co_op_coordinator_id = 1;

-- Update Work-Term Grade

UPDATE workterm
SET grade = 95
WHERE workterm_id = 1;