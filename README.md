# UXID 241 Cookbook

This repository contains my quarter-long web cookbook for UXID 241. The project will be developed throughout the term as I learn and apply PHP and other web development concepts.

## Running the project locally

1. Clone this repository into your `htdocs` folder,  inside your installed MAMP or XAMPP folder. In this project I used MAMP.

2. Start the local Apache and MySQL servers. If a different browser opens, then it's running.

3. Create a MySQL database named `entire_recipe_db`.

4. Import my `schema.sql` code into `entire_recipe_db` SQL tab, then hit go, to create the required tables and seed data.

5. Copy `config.example.php` and rename the copy to `config.php`. 

6. Update `config.php` with your database credentials for your local environment.

7. Open the project through `localhost` in a web browser. Do not open `index.php` directly from your htdocs folder.

## Case Study

You can read this project's case study here: https://digmstudents.westphal.drexel.edu/~ays37/idm232-cook/case-study.html


## AI use
All AI-generated code in this project will be cited inline, according to the course AI policy with comments.

Week 2 set up: I used ChatGPT Pro to help me understand the project setup instructions, configure MAMP, and set up my PHP structure. This portion of code may not exist anymore upon further development throughout weekly projects.

Week 6: I used ChatGPT to assist in setting up the recipe category filtration system so that users are able to click on the individual category buttons and see the correct subsequent recipes below, whilst still searching in the search bar. 

Week 7: I used ChatGPT to assist in fostering a secure admin session upon email and password authentication. Only the right email and password lets users enter the admin panel if they put in the valid credentials.

Week 8: I used ChatGPT to assist in secure CRUD functionalities that enable users to create, read, update, and delete recipes. Some actions are carried out from form input, while others are through buttons. 

Week 9: I used ChatGPT to assist in sanitizing the image filename, turning the origional file name into one that is completely lowercase, clear of non letter or number chracters,  trimmed of excess characters, and showcases its actual file extension type. AI was also usedto help create the register page that enables users to create an account.

Week 10: I used ChatGPT to build out an extanded form for the create and edit page, allowing users to update or add instructions and instruction images to the recipe book. I also used claude to explain how the pages interwork with each other and what certain complex sections of code are doing to help me fully understand what's been biult.