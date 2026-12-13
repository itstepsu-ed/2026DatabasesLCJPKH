
CREATE TABLE co_op_coordinator (
    co_op_coordinator_id INT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL
);

CREATE TABLE employer (
    employer_id INT PRIMARY KEY,
    company_name VARCHAR(100) NOT NULL,
    email_address VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NOT NULL
);

CREATE TABLE student (
    student_id INT PRIMARY KEY,
    workterm_status BOOLEAN NOT NULL DEFAULT FALSE,
    gpa FLOAT CHECK (gpa BETWEEN 0.0 AND 4.0),
    Student_name VARCHAR(100) NOT NULL
);

CREATE TABLE positions (
    position_id INT PRIMARY KEY,
    Salary DECIMAL(10,2) NOT NULL,
    Location VARCHAR(100) NOT NULL,
    Job_Title VARCHAR(100) NOT NULL,
    co_op_coordinator_id INT NOT NULL,
    is_filled BOOLEAN NOT NULL DEFAULT FALSE,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    CHECK (status IN ('Pending', 'Approved', 'Rejected')),
    FOREIGN KEY (co_op_coordinator_id) REFERENCES co_op_coordinator(co_op_coordinator_id)
);

CREATE TABLE workterm (
    workterm_id INT PRIMARY KEY,
    student_id INT NOT NULL,
    position_id INT NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE,
    grade INT CHECK (grade BETWEEN 0 AND 100),
    FOREIGN KEY (student_id) REFERENCES student(student_id),
    FOREIGN KEY (position_id) REFERENCES positions(position_id)
);

CREATE TABLE apply_to (
    application_id INT PRIMARY KEY,
    application_Date DATE NOT NULL,
    student_id INT NOT NULL,
    position_id INT NOT NULL,
    UNIQUE (student_id, position_id),
    FOREIGN KEY (student_id) REFERENCES student(student_id),
    FOREIGN KEY (position_id) REFERENCES positions(position_id)
);

CREATE TABLE offer (
    position_id INT NOT NULL,
    employer_id INT NOT NULL,
    PRIMARY KEY (position_id, employer_id),
    FOREIGN KEY (position_id) REFERENCES positions(position_id),
    FOREIGN KEY (employer_id) REFERENCES employer(employer_id)
);
