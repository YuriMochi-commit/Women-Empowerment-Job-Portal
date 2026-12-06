CREATE TABLE IF NOT EXISTS users (
  id {PK},
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  role VARCHAR(10) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  must_change_password INT NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL
){OPT};
CREATE TABLE IF NOT EXISTS profiles (
  user_id INT NOT NULL PRIMARY KEY,
  date_of_birth VARCHAR(10), nationality VARCHAR(60), nrc VARCHAR(60),
  marital_status VARCHAR(20), religion VARCHAR(60), languages VARCHAR(255),
  skills VARCHAR(500), qualification TEXT, experience TEXT, address TEXT,
  photo_file VARCHAR(80), cv_file VARCHAR(80),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
){OPT};
CREATE TABLE IF NOT EXISTS companies (
  user_id INT NOT NULL PRIMARY KEY,
  company_name VARCHAR(150) NOT NULL,
  description TEXT, website VARCHAR(255), address VARCHAR(255),
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
){OPT};
CREATE TABLE IF NOT EXISTS jobs (
  id {PK},
  employer_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  location VARCHAR(100) NOT NULL,
  job_type VARCHAR(20) NOT NULL,
  category VARCHAR(60) NOT NULL,
  salary_min INT, salary_max INT,
  description TEXT NOT NULL, requirements TEXT, benefits TEXT,
  deadline VARCHAR(10),
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE
){OPT};
CREATE TABLE IF NOT EXISTS applications (
  id {PK},
  job_id INT NOT NULL,
  user_id INT NOT NULL,
  cover_letter TEXT,
  status VARCHAR(12) NOT NULL DEFAULT 'submitted',
  created_at VARCHAR(19) NOT NULL,
  UNIQUE (job_id, user_id),
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
){OPT};
CREATE TABLE IF NOT EXISTS saved_jobs (
  user_id INT NOT NULL,
  job_id INT NOT NULL,
  PRIMARY KEY (user_id, job_id),
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
){OPT};
CREATE TABLE IF NOT EXISTS reports (
  id {PK},
  job_id INT NOT NULL,
  user_id INT NOT NULL,
  reason TEXT NOT NULL,
  handled INT NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
){OPT};
CREATE TABLE IF NOT EXISTS messages (
  id {PK},
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  handled INT NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL
){OPT};
CREATE TABLE IF NOT EXISTS login_attempts (
  id {PK},
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at VARCHAR(19) NOT NULL
){OPT};
