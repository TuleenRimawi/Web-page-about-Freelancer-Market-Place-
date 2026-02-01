<?php
$CATS = [
  "Web Development" => ["Frontend Development","Backend Development","Full Stack Development","WordPress Development"],
  "Graphic Design" => ["Logo Design","Brand Identity","Print Design","Illustration"],
  "Writing & Translation" => ["Article Writing","Copywriting","Proofreading","Translation","Technical Writing"],
  "Digital Marketing" => ["SEO","Social Media Marketing","Email Marketing","Content Marketing","PPC Advertising"],
  "Video & Animation" => ["Video Editing","Animation","Whiteboard Animation","Video Production"],
  "Music & Audio" => ["Voice Over","Mixing & Mastering","Music Production","Sound Design"],
  "Business Consulting" => ["Business Planning","Financial Consulting","Legal Consulting","HR Consulting"],
  "Tutoring & Education" => ["Math Tutoring","Programming Tutoring","Language Tutoring","Exam Prep"]
];

function is_valid_category($cat, $CATS) {
  return isset($CATS[$cat]);
}

function is_valid_subcategory($cat, $sub, $CATS) {
  return isset($CATS[$cat]) && in_array($sub, $CATS[$cat], true);
}
