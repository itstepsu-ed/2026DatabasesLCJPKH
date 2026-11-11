CREATE TABLE co_op_coordinator (
  co_op_coordinator_id INT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL
);

CREATE TABLE workterm (
  workterm_id INT PRIMARY KEY,
  start_date DATE NOT NULL,
  end_date DATE,
  grade INT CHECK (grade BETWEEN 0 AND 100)
);

CREATE TABLE employer (
  employer_id INT PRIMARY KEY,
  company_name VARCHAR(100) NOT NULL,
  email_address VARCHAR(100) NOT NULL,     
  phone_number VARCHAR(20) NOT NULL
);

CREATE TABLE position (
  position_id INT PRIMARY KEY,
  Salary FLOAT NOT NULL,
  Location VARCHAR(100) NOT NULL,
  Job_Title VARCHAR(100) NOT NULL,
  co_op_coordinator_id INT REFERENCES co_op_coordinator(co_op_coordinator_id)
  is_filled BOOLEAN NOT NULL DEFAULT FALSE,
);

CREATE TABLE student (
  student_id INT PRIMARY KEY,
  workterm_status BOOLEAN NOT NULL,
  gpa FLOAT CHECK (gpa BETWEEN 0.0 AND 4.0),
  Student_name VARCHAR(100) NOT NULL,
  workterm_id INT REFERENCES workterm(workterm_id)
);

CREATE TABLE apply_to (
  application_id INT PRIMARY KEY,
  application_Date DATE NOT NULL,
  student_id INT REFERENCES student(student_id),
  position_id INT REFERENCES position(position_id)
);

CREATE TABLE offer (
  position_id INT REFERENCES position(position_id),
  employer_id INT REFERENCES employer(employer_id)
);
