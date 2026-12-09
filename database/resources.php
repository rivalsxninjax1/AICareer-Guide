<?php
/*
 * Curated catalog of FREE learning resources.
 *
 * The AI can only attach resources from this list to roadmap tasks (by slug), so learners
 * never get invented, dead or paid links. When nothing fits, the app adds a free search
 * link instead (see ResourceCatalog::searchLinks).
 *
 * Edit freely, then run:   php bin/console resources:sync
 * Check links any time:     php bin/console resources:check
 *
 * Format: slug => [title, url, provider, kind, level, tags]
 * kind:  course | docs | lab | video | book | practice | article | roadmap
 * level: beginner | intermediate | advanced | all
 */
return [
    // ── General / roadmaps / career ───────────────────────────────────────────────
    'roadmap-sh'            => ['roadmap.sh — role & skill roadmaps', 'https://roadmap.sh/', 'roadmap.sh', 'roadmap', 'all', 'career,programming-basics,web-backend,devops,security-fundamentals,data-analysis'],
    'teach-yourself-cs'     => ['Teach Yourself Computer Science', 'https://teachyourselfcs.com/', 'TeachYourselfCS', 'roadmap', 'intermediate', 'programming-basics,os,networking,dsa,databases'],
    'tech-interview-hb'     => ['Tech Interview Handbook', 'https://www.techinterviewhandbook.org/', 'Tech Interview Handbook', 'article', 'all', 'interview,career,dsa'],
    'tih-resume'            => ['Tech Interview Handbook — Resume guide', 'https://www.techinterviewhandbook.org/resume/', 'Tech Interview Handbook', 'article', 'all', 'career,interview'],
    'coding-interview-univ' => ['Coding Interview University', 'https://github.com/jwasham/coding-interview-university', 'GitHub', 'roadmap', 'intermediate', 'dsa,interview'],
    'gh-profile-readme'     => ['GitHub Docs — Managing your profile README', 'https://docs.github.com/en/account-and-profile/setting-up-and-managing-your-github-profile/customizing-your-profile/managing-your-profile-readme', 'GitHub Docs', 'docs', 'beginner', 'git,career,portfolio-projects'],
    'github-skills'         => ['GitHub Skills — interactive courses', 'https://skills.github.com/', 'GitHub', 'course', 'beginner', 'git,ci-cd,career'],
    'build-your-own-x'      => ['Build Your Own X — project tutorials', 'https://github.com/codecrafters-io/build-your-own-x', 'GitHub', 'practice', 'intermediate', 'portfolio-projects,programming-basics,system-design'],
    'app-ideas'             => ['App Ideas — graded project list', 'https://github.com/florinpop17/app-ideas', 'GitHub', 'practice', 'all', 'portfolio-projects,javascript,web-backend'],
    'public-apis'           => ['Public APIs — free APIs for projects', 'https://github.com/public-apis/public-apis', 'GitHub', 'practice', 'all', 'portfolio-projects,api'],
    'frontend-mentor'       => ['Frontend Mentor — free challenges', 'https://www.frontendmentor.io/challenges', 'Frontend Mentor', 'practice', 'all', 'html-css,javascript,react,portfolio-projects'],
    'exercism'              => ['Exercism — free coding practice with mentoring', 'https://exercism.org/tracks', 'Exercism', 'practice', 'all', 'programming-basics,python,javascript,java,go,rust,csharp,php,kotlin'],
    'yc-startup-school'     => ['Y Combinator Startup School', 'https://www.startupschool.org/', 'Y Combinator', 'course', 'all', 'product'],

    // ── Programming foundations ───────────────────────────────────────────────────
    'cs50x'                 => ['CS50x — Introduction to Computer Science', 'https://cs50.harvard.edu/x/', 'Harvard CS50', 'course', 'beginner', 'programming-basics,c,python,sql,html-css'],
    'cs50p'                 => ['CS50P — Introduction to Programming with Python', 'https://cs50.harvard.edu/python/', 'Harvard CS50', 'course', 'beginner', 'python,programming-basics'],
    'cs50w'                 => ['CS50W — Web Programming with Python and JavaScript', 'https://cs50.harvard.edu/web/', 'Harvard CS50', 'course', 'intermediate', 'web-backend,python,javascript,sql,api'],
    'cs50sql'               => ['CS50 SQL — Introduction to Databases', 'https://cs50.harvard.edu/sql/', 'Harvard CS50', 'course', 'beginner', 'sql,databases'],
    'missing-semester'      => ['The Missing Semester of Your CS Education (MIT)', 'https://missing.csail.mit.edu/', 'MIT', 'course', 'beginner', 'linux,shell,git,programming-basics'],
    'nand2tetris'           => ['Nand2Tetris — build a computer from first principles', 'https://www.nand2tetris.org/', 'Nand2Tetris', 'course', 'intermediate', 'os,programming-basics'],
    'ostep'                 => ['Operating Systems: Three Easy Pieces (free book)', 'https://pages.cs.wisc.edu/~remzi/OSTEP/', 'Univ. of Wisconsin', 'book', 'intermediate', 'os,linux'],
    'python-tutorial'       => ['The official Python Tutorial', 'https://docs.python.org/3/tutorial/', 'Python.org', 'docs', 'beginner', 'python'],
    'automate-boring'       => ['Automate the Boring Stuff with Python (free online book)', 'https://automatetheboringstuff.com/', 'Al Sweigart', 'book', 'beginner', 'python,programming-basics'],
    'think-python'          => ['Think Python, 3rd edition (free online book)', 'https://allendowney.github.io/ThinkPython/', 'Allen Downey', 'book', 'beginner', 'python,programming-basics'],
    'freecodecamp'          => ['freeCodeCamp — certifications curriculum', 'https://www.freecodecamp.org/learn/', 'freeCodeCamp', 'course', 'beginner', 'html-css,javascript,python,data-analysis,programming-basics'],
    'odin-project'          => ['The Odin Project — full-stack curriculum', 'https://www.theodinproject.com/', 'The Odin Project', 'course', 'beginner', 'html-css,javascript,react,node,git,web-backend'],
    'mdn-learn'             => ['MDN — Learn web development', 'https://developer.mozilla.org/en-US/docs/Learn_web_development', 'MDN Web Docs', 'course', 'beginner', 'html-css,javascript,accessibility'],
    'mdn-js-guide'          => ['MDN — JavaScript Guide', 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide', 'MDN Web Docs', 'docs', 'all', 'javascript'],
    'mdn-http'              => ['MDN — HTTP reference and guides', 'https://developer.mozilla.org/en-US/docs/Web/HTTP', 'MDN Web Docs', 'docs', 'all', 'api,web-backend,networking,web-security'],
    'javascript-info'       => ['The Modern JavaScript Tutorial', 'https://javascript.info/', 'javascript.info', 'book', 'all', 'javascript'],
    'typescript-handbook'   => ['TypeScript Handbook', 'https://www.typescriptlang.org/docs/handbook/intro.html', 'TypeScript', 'docs', 'intermediate', 'typescript,javascript'],
    'react-learn'           => ['React — official Learn guide', 'https://react.dev/learn', 'React', 'docs', 'beginner', 'react,javascript'],
    'fullstackopen'         => ['Full Stack Open (University of Helsinki)', 'https://fullstackopen.com/en/', 'Univ. of Helsinki', 'course', 'intermediate', 'react,node,typescript,testing,api,web-backend'],
    'node-learn'            => ['Node.js — official Learn section', 'https://nodejs.org/en/learn', 'Node.js', 'docs', 'beginner', 'node,javascript,web-backend'],
    'web-dev-learn'         => ['web.dev — Learn CSS, HTML, performance', 'https://web.dev/learn', 'Google web.dev', 'course', 'all', 'html-css,accessibility'],
    'web-dev-a11y'          => ['web.dev — Learn Accessibility', 'https://web.dev/learn/accessibility', 'Google web.dev', 'course', 'beginner', 'accessibility,ui-ux,html-css'],
    'php-right-way'         => ['PHP: The Right Way', 'https://phptherightway.com/', 'PHP The Right Way', 'docs', 'intermediate', 'php,web-backend'],
    'php-manual'            => ['PHP Manual', 'https://www.php.net/manual/en/', 'PHP.net', 'docs', 'all', 'php'],
    'django-tutorial'       => ['Django — official tutorial', 'https://docs.djangoproject.com/en/stable/intro/tutorial01/', 'Django', 'docs', 'beginner', 'python,web-backend,api'],
    'java-mooc'             => ['Java Programming MOOC (University of Helsinki)', 'https://java-programming.mooc.fi/', 'Univ. of Helsinki', 'course', 'beginner', 'java,programming-basics'],
    'dev-java'              => ['dev.java — Learn Java', 'https://dev.java/learn/', 'Oracle', 'docs', 'all', 'java'],
    'go-tour'               => ['A Tour of Go', 'https://go.dev/tour/', 'Go', 'course', 'beginner', 'go'],
    'rust-book'             => ['The Rust Programming Language (book)', 'https://doc.rust-lang.org/book/', 'Rust', 'book', 'intermediate', 'rust'],
    'csharp-learn'          => ['C# documentation and tutorials', 'https://learn.microsoft.com/en-us/dotnet/csharp/', 'Microsoft Learn', 'docs', 'all', 'csharp,game-dev'],
    'kotlin-docs'           => ['Kotlin — Getting started', 'https://kotlinlang.org/docs/getting-started.html', 'JetBrains', 'docs', 'beginner', 'kotlin,android'],
    'rest-api-design'       => ['Web API design best practices', 'https://learn.microsoft.com/en-us/azure/architecture/best-practices/api-design', 'Microsoft Learn', 'article', 'intermediate', 'api,web-backend,system-design'],

    // ── Git, Linux, networking ────────────────────────────────────────────────────
    'pro-git'               => ['Pro Git (free book)', 'https://git-scm.com/book/en/v2', 'git-scm.com', 'book', 'all', 'git'],
    'learn-git-branching'   => ['Learn Git Branching (interactive)', 'https://learngitbranching.js.org/', 'learngitbranching', 'practice', 'beginner', 'git'],
    'linux-journey'         => ['Linux Journey', 'https://linuxjourney.com/', 'Linux Journey', 'course', 'beginner', 'linux,shell'],
    'linux-upskill'         => ['Linux Upskill Challenge', 'https://linuxupskillchallenge.org/', 'Linux Upskill', 'course', 'beginner', 'linux,shell,it-support'],
    'tlcl'                  => ['The Linux Command Line (free book)', 'https://linuxcommand.org/tlcl.php', 'linuxcommand.org', 'book', 'beginner', 'linux,shell'],
    'otw-bandit'            => ['OverTheWire — Bandit wargame', 'https://overthewire.org/wargames/bandit/', 'OverTheWire', 'lab', 'beginner', 'linux,shell,offensive-security,security-fundamentals'],
    'cloudflare-learning'   => ['Cloudflare Learning Center — networking & security concepts', 'https://www.cloudflare.com/learning/', 'Cloudflare', 'article', 'beginner', 'networking,security-fundamentals,web-security'],
    'practical-networking'  => ['Practical Networking — networking fundamentals', 'https://www.practicalnetworking.net/', 'Practical Networking', 'article', 'beginner', 'networking'],
    'beej-network'          => ['Beej\'s Guide to Network Programming', 'https://beej.us/guide/bgnet/', 'Beej', 'book', 'intermediate', 'networking,c'],
    'professor-messer'      => ['Professor Messer — free CompTIA A+, Network+ and Security+ courses', 'https://www.professormesser.com/', 'Professor Messer', 'video', 'beginner', 'it-support,networking,security-fundamentals'],
    'wireshark-docs'        => ['Wireshark User\'s Guide', 'https://www.wireshark.org/docs/', 'Wireshark', 'docs', 'intermediate', 'networking,blue-team'],

    // ── Databases & SQL ───────────────────────────────────────────────────────────
    'sqlbolt'               => ['SQLBolt — interactive SQL lessons', 'https://sqlbolt.com/', 'SQLBolt', 'practice', 'beginner', 'sql,databases'],
    'select-star-sql'       => ['Select Star SQL (interactive book)', 'https://selectstarsql.com/', 'Select Star SQL', 'book', 'beginner', 'sql,data-analysis'],
    'postgres-tutorial'     => ['PostgreSQL — official tutorial', 'https://www.postgresql.org/docs/current/tutorial.html', 'PostgreSQL', 'docs', 'beginner', 'sql,databases'],
    'mysql-tutorial'        => ['MySQL — official tutorial', 'https://dev.mysql.com/doc/refman/8.4/en/tutorial.html', 'MySQL', 'docs', 'beginner', 'sql,databases'],

    // ── DSA & system design ───────────────────────────────────────────────────────
    'neetcode-roadmap'      => ['NeetCode — problem roadmap', 'https://neetcode.io/roadmap', 'NeetCode', 'practice', 'intermediate', 'dsa,interview'],
    'leetcode'              => ['LeetCode — problem set (free problems)', 'https://leetcode.com/problemset/', 'LeetCode', 'practice', 'all', 'dsa,interview'],
    'open-data-structures'  => ['Open Data Structures (free book)', 'https://opendatastructures.org/', 'Pat Morin', 'book', 'intermediate', 'dsa'],
    'cp-algorithms'         => ['CP-Algorithms', 'https://cp-algorithms.com/', 'cp-algorithms', 'docs', 'advanced', 'dsa'],
    'system-design-primer'  => ['The System Design Primer', 'https://github.com/donnemartin/system-design-primer', 'GitHub', 'roadmap', 'intermediate', 'system-design,interview,web-backend'],

    // ── Cybersecurity ─────────────────────────────────────────────────────────────
    'cs50-cyber'            => ['CS50 Cybersecurity', 'https://cs50.harvard.edu/cybersecurity/', 'Harvard CS50', 'course', 'beginner', 'security-fundamentals'],
    'thm-presecurity'       => ['TryHackMe — Pre Security path (free rooms)', 'https://tryhackme.com/path/outline/presecurity', 'TryHackMe', 'lab', 'beginner', 'security-fundamentals,networking,linux,offensive-security,blue-team'],
    'portswigger-academy'   => ['PortSwigger Web Security Academy', 'https://portswigger.net/web-security', 'PortSwigger', 'lab', 'all', 'web-security,offensive-security'],
    'owasp-top10'           => ['OWASP Top 10', 'https://owasp.org/www-project-top-ten/', 'OWASP', 'docs', 'beginner', 'web-security,security-fundamentals'],
    'owasp-cheatsheets'     => ['OWASP Cheat Sheet Series', 'https://cheatsheetseries.owasp.org/', 'OWASP', 'docs', 'intermediate', 'web-security,web-backend'],
    'owasp-juice-shop'      => ['OWASP Juice Shop — vulnerable app to practise on', 'https://owasp.org/www-project-juice-shop/', 'OWASP', 'lab', 'intermediate', 'web-security,offensive-security'],
    'hacker101'             => ['Hacker101 — free web hacking classes', 'https://www.hacker101.com/', 'HackerOne', 'course', 'beginner', 'web-security,offensive-security'],
    'picoctf'               => ['picoCTF — beginner capture-the-flag practice', 'https://picoctf.org/', 'Carnegie Mellon', 'lab', 'beginner', 'offensive-security,security-fundamentals'],
    'otw-wargames'          => ['OverTheWire — all wargames', 'https://overthewire.org/wargames/', 'OverTheWire', 'lab', 'intermediate', 'offensive-security,linux'],
    'pwn-college'           => ['pwn.college — hands-on security dojos', 'https://pwn.college/', 'Arizona State Univ.', 'lab', 'intermediate', 'offensive-security,linux,c'],
    'root-me'               => ['Root Me — security challenges', 'https://www.root-me.org/', 'Root Me', 'lab', 'all', 'offensive-security,web-security'],
    'cyberdefenders'        => ['CyberDefenders — blue team labs (free tier)', 'https://cyberdefenders.org/blueteam-ctf-challenges/', 'CyberDefenders', 'lab', 'intermediate', 'blue-team'],
    'btlo'                  => ['Blue Team Labs Online (free investigations)', 'https://blueteamlabs.online/', 'Security Blue Team', 'lab', 'intermediate', 'blue-team'],
    'malware-traffic'       => ['Malware-Traffic-Analysis.net — PCAP exercises', 'https://www.malware-traffic-analysis.net/training-exercises.html', 'malware-traffic-analysis.net', 'practice', 'intermediate', 'blue-team,networking'],
    'mitre-attack'          => ['MITRE ATT&CK knowledge base', 'https://attack.mitre.org/', 'MITRE', 'docs', 'intermediate', 'blue-team,offensive-security'],
    'nist-csf'              => ['NIST Cybersecurity Framework', 'https://www.nist.gov/cyberframework', 'NIST', 'docs', 'intermediate', 'security-fundamentals,blue-team'],
    'security-onion-docs'   => ['Security Onion documentation', 'https://docs.securityonion.net/', 'Security Onion', 'docs', 'intermediate', 'blue-team,monitoring'],
    'sc900'                 => ['Microsoft SC-900 — Security, Compliance & Identity fundamentals', 'https://learn.microsoft.com/en-us/credentials/certifications/security-compliance-and-identity-fundamentals/', 'Microsoft Learn', 'course', 'beginner', 'security-fundamentals,azure,cloud'],

    // ── Cloud & DevOps ────────────────────────────────────────────────────────────
    'aws-skill-builder'     => ['AWS Skill Builder (free digital courses)', 'https://skillbuilder.aws/', 'AWS', 'course', 'beginner', 'aws,cloud'],
    'aws-well-architected'  => ['AWS Well-Architected Framework', 'https://aws.amazon.com/architecture/well-architected/', 'AWS', 'docs', 'intermediate', 'aws,cloud,system-design'],
    'az900'                 => ['Microsoft Learn — Azure Fundamentals (AZ-900) path', 'https://learn.microsoft.com/en-us/training/courses/az-900t00', 'Microsoft Learn', 'course', 'beginner', 'azure,cloud'],
    'gcp-skills-boost'      => ['Google Cloud Skills Boost', 'https://www.cloudskillsboost.google/', 'Google Cloud', 'course', 'beginner', 'gcp,cloud'],
    'docker-get-started'    => ['Docker — Get started', 'https://docs.docker.com/get-started/', 'Docker', 'docs', 'beginner', 'docker,devops'],
    'k8s-tutorials'         => ['Kubernetes — official tutorials', 'https://kubernetes.io/docs/tutorials/', 'Kubernetes', 'docs', 'intermediate', 'kubernetes,devops'],
    'k8s-hard-way'          => ['Kubernetes The Hard Way', 'https://github.com/kelseyhightower/kubernetes-the-hard-way', 'GitHub', 'lab', 'advanced', 'kubernetes,devops,linux'],
    'terraform-tutorials'   => ['Terraform — official tutorials', 'https://developer.hashicorp.com/terraform/tutorials', 'HashiCorp', 'docs', 'beginner', 'iac,devops,cloud'],
    'ansible-getting-started'=> ['Ansible — Getting started', 'https://docs.ansible.com/ansible/latest/getting_started/index.html', 'Ansible', 'docs', 'beginner', 'iac,devops,linux'],
    'github-actions-docs'   => ['GitHub Actions documentation', 'https://docs.github.com/en/actions', 'GitHub Docs', 'docs', 'beginner', 'ci-cd,devops,git'],
    'prometheus-docs'       => ['Prometheus — introduction', 'https://prometheus.io/docs/introduction/overview/', 'Prometheus', 'docs', 'intermediate', 'monitoring,devops'],
    'devops-exercises'      => ['DevOps Exercises (interview & practice questions)', 'https://github.com/bregman-arie/devops-exercises', 'GitHub', 'practice', 'all', 'devops,interview,linux,docker,kubernetes,cloud'],
    '90daysofdevops'        => ['90DaysOfDevOps', 'https://github.com/MichaelCade/90DaysOfDevOps', 'GitHub', 'roadmap', 'beginner', 'devops,docker,kubernetes,ci-cd,iac,cloud'],

    // ── Data, BI, ML ──────────────────────────────────────────────────────────────
    'kaggle-learn'          => ['Kaggle Learn — micro-courses', 'https://www.kaggle.com/learn', 'Kaggle', 'course', 'beginner', 'python,data-analysis,machine-learning,sql,visualization'],
    'pandas-getting-started'=> ['pandas — Getting started', 'https://pandas.pydata.org/docs/getting_started/index.html', 'pandas', 'docs', 'beginner', 'data-analysis,python'],
    'pdsh'                  => ['Python Data Science Handbook (free online)', 'https://jakevdp.github.io/PythonDataScienceHandbook/', 'Jake VanderPlas', 'book', 'intermediate', 'data-analysis,python,machine-learning,visualization'],
    'khan-stats'            => ['Khan Academy — Statistics and probability', 'https://www.khanacademy.org/math/statistics-probability', 'Khan Academy', 'course', 'beginner', 'statistics,math'],
    'think-stats'           => ['Think Stats, 3rd edition (free online book)', 'https://allendowney.github.io/ThinkStats/', 'Allen Downey', 'book', 'intermediate', 'statistics,python,data-analysis'],
    'statquest'             => ['StatQuest (YouTube) — statistics & ML explained', 'https://www.youtube.com/@statquest', 'StatQuest', 'video', 'all', 'statistics,machine-learning'],
    'powerbi-learn'         => ['Microsoft Learn — Power BI training', 'https://learn.microsoft.com/en-us/training/powerplatform/power-bi', 'Microsoft Learn', 'course', 'beginner', 'bi,visualization,data-analysis'],
    'tableau-training'      => ['Tableau — free training videos', 'https://www.tableau.com/learn/training', 'Tableau', 'video', 'beginner', 'bi,visualization'],
    'excel-training'        => ['Microsoft Excel help & learning', 'https://support.microsoft.com/en-us/excel', 'Microsoft', 'docs', 'beginner', 'excel,bi,data-analysis'],
    'google-ml-crash'       => ['Google Machine Learning Crash Course', 'https://developers.google.com/machine-learning/crash-course', 'Google', 'course', 'beginner', 'machine-learning'],
    'cs50-ai'               => ['CS50 AI — Introduction to AI with Python', 'https://cs50.harvard.edu/ai/', 'Harvard CS50', 'course', 'intermediate', 'machine-learning,python'],
    'fast-ai'               => ['fast.ai — Practical Deep Learning for Coders', 'https://course.fast.ai/', 'fast.ai', 'course', 'intermediate', 'deep-learning,machine-learning,python'],
    'sklearn-tutorial'      => ['scikit-learn tutorials', 'https://scikit-learn.org/stable/tutorial/index.html', 'scikit-learn', 'docs', 'intermediate', 'machine-learning,python'],
    'd2l'                   => ['Dive into Deep Learning (free book)', 'https://d2l.ai/', 'd2l.ai', 'book', 'advanced', 'deep-learning,math'],
    'pytorch-tutorials'     => ['PyTorch tutorials', 'https://pytorch.org/tutorials/', 'PyTorch', 'docs', 'intermediate', 'deep-learning,python'],
    'hf-learn'              => ['Hugging Face — free courses (LLMs, agents, NLP)', 'https://huggingface.co/learn', 'Hugging Face', 'course', 'intermediate', 'deep-learning,machine-learning'],
    'karpathy-zero-hero'    => ['Neural Networks: Zero to Hero (Andrej Karpathy)', 'https://karpathy.ai/zero-to-hero.html', 'Andrej Karpathy', 'video', 'intermediate', 'deep-learning,python'],
    'mml-book'              => ['Mathematics for Machine Learning (free book)', 'https://mml-book.github.io/', 'Deisenroth et al.', 'book', 'advanced', 'math,machine-learning'],
    '3b1b-linear-algebra'   => ['3Blue1Brown — Essence of Linear Algebra', 'https://www.3blue1brown.com/topics/linear-algebra', '3Blue1Brown', 'video', 'beginner', 'math,machine-learning'],

    // ── Mobile ────────────────────────────────────────────────────────────────────
    'android-compose'       => ['Android Basics with Compose', 'https://developer.android.com/courses/android-basics-compose/course', 'Android Developers', 'course', 'beginner', 'android,kotlin,mobile'],
    'flutter-docs'          => ['Flutter documentation', 'https://docs.flutter.dev/', 'Flutter', 'docs', 'beginner', 'dart-flutter,mobile'],
    'react-native-docs'     => ['React Native — Getting started', 'https://reactnative.dev/docs/getting-started', 'React Native', 'docs', 'beginner', 'mobile,react,javascript'],
    'develop-in-swift'      => ['Apple — Develop in Swift tutorials', 'https://developer.apple.com/tutorials/develop-in-swift', 'Apple', 'course', 'beginner', 'swift,ios,mobile'],
    'hws-100-swiftui'       => ['Hacking with Swift — 100 Days of SwiftUI', 'https://www.hackingwithswift.com/100/swiftui', 'Hacking with Swift', 'course', 'beginner', 'swift,ios,mobile'],

    // ── UI / UX ───────────────────────────────────────────────────────────────────
    'laws-of-ux'            => ['Laws of UX', 'https://lawsofux.com/', 'Laws of UX', 'article', 'beginner', 'ui-ux'],
    'nngroup-articles'      => ['Nielsen Norman Group — UX articles', 'https://www.nngroup.com/articles/', 'NN/g', 'article', 'all', 'ui-ux,accessibility'],
    'material-design'       => ['Material Design 3 guidelines', 'https://m3.material.io/', 'Google', 'docs', 'all', 'ui-ux,android'],
    'apple-hig'             => ['Apple Human Interface Guidelines', 'https://developer.apple.com/design/human-interface-guidelines', 'Apple', 'docs', 'all', 'ui-ux,ios'],
    'wcag-quickref'         => ['WCAG 2.2 Quick Reference', 'https://www.w3.org/WAI/WCAG22/quickref/', 'W3C', 'docs', 'intermediate', 'accessibility,ui-ux'],
    'figma-youtube'         => ['Figma (YouTube) — tutorials', 'https://www.youtube.com/@Figma', 'Figma', 'video', 'beginner', 'ui-ux'],

    // ── QA / testing ──────────────────────────────────────────────────────────────
    'test-automation-u'     => ['Test Automation University (free courses)', 'https://testautomationu.applitools.com/', 'Applitools', 'course', 'all', 'testing'],
    'playwright-docs'       => ['Playwright — Getting started', 'https://playwright.dev/docs/intro', 'Playwright', 'docs', 'beginner', 'testing,javascript'],
    'selenium-docs'         => ['Selenium documentation', 'https://www.selenium.dev/documentation/', 'Selenium', 'docs', 'beginner', 'testing'],
    'istqb-ctfl'            => ['ISTQB Foundation Level syllabus (free download)', 'https://www.istqb.org/certifications/certified-tester-foundation-level', 'ISTQB', 'docs', 'beginner', 'testing'],

    // ── Project & product management ──────────────────────────────────────────────
    'scrum-guide'           => ['The Scrum Guide', 'https://scrumguides.org/scrum-guide.html', 'Scrum.org', 'docs', 'beginner', 'agile,project-management'],
    'atlassian-agile'       => ['Atlassian Agile Coach', 'https://www.atlassian.com/agile', 'Atlassian', 'article', 'beginner', 'agile,project-management,product'],
    'atlassian-pm'          => ['Atlassian — Product management guide', 'https://www.atlassian.com/agile/product-management', 'Atlassian', 'article', 'beginner', 'product'],

    // ── Blockchain & game dev ─────────────────────────────────────────────────────
    'cryptozombies'         => ['CryptoZombies — learn Solidity by building', 'https://cryptozombies.io/', 'CryptoZombies', 'course', 'beginner', 'blockchain'],
    'ethereum-dev-docs'     => ['Ethereum developer docs', 'https://ethereum.org/en/developers/docs/', 'ethereum.org', 'docs', 'all', 'blockchain'],
    'solidity-docs'         => ['Solidity documentation', 'https://docs.soliditylang.org/', 'Solidity', 'docs', 'intermediate', 'blockchain'],
    'cyfrin-updraft'        => ['Cyfrin Updraft — free smart contract courses', 'https://updraft.cyfrin.io/', 'Cyfrin', 'course', 'all', 'blockchain,web-security'],
    'unity-learn'           => ['Unity Learn', 'https://learn.unity.com/', 'Unity', 'course', 'beginner', 'game-dev,csharp'],
    'godot-docs'            => ['Godot Engine documentation', 'https://docs.godotengine.org/en/stable/', 'Godot', 'docs', 'beginner', 'game-dev'],
    'unreal-learning'       => ['Unreal Engine — learning library', 'https://dev.epicgames.com/community/unreal-engine/learning', 'Epic Games', 'course', 'beginner', 'game-dev'],
    'game-prog-patterns'    => ['Game Programming Patterns (free online book)', 'https://gameprogrammingpatterns.com/', 'Robert Nystrom', 'book', 'intermediate', 'game-dev,system-design'],
    'learnopengl'           => ['LearnOpenGL', 'https://learnopengl.com/', 'LearnOpenGL', 'book', 'intermediate', 'game-dev,c'],
];
