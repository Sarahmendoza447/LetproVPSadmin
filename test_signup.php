<?php
// test_signup.php - minimal form POST to the signup backend to simulate small file uploads
$url = 'http://localhost/Thesis/Faculty Signup copy/signup_backend.php';

// Create a small temporary PNG file
$tmpImg = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_profile.png';
file_put_contents($tmpImg, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));

$post = [];
$post['lastname'] = 'Tester';
$post['firstname'] = 'Unit';
$post['mi'] = 'T';
$post['gender'] = 'Male';
$post['email'] = 'testuser+' . time() . '@example.com';
$post['password'] = 'Str0ngP@ssw0rd!';
$post['school'] = 'Other';
$post['other_school'] = 'Outside Institute';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'lastname' => $post['lastname'],
    'firstname' => $post['firstname'],
    'mi' => $post['mi'],
    'gender' => $post['gender'],
    'email' => $post['email'],
    'password' => $post['password'],
    'school' => $post['school'],
    'other_school' => $post['other_school'],
    'profile_upload' => new CURLFile($tmpImg, 'image/png', 'profile.png'),
    'id_upload' => new CURLFile($tmpImg, 'image/png', 'id.pdf'),
    'cor_upload' => new CURLFile($tmpImg, 'image/png', 'cor.pdf')
]);

$res = curl_exec($ch);
if ($res === false) {
    echo "CURL failed: " . curl_error($ch) . PHP_EOL;
} else {
    echo "Response: \n" . $res . PHP_EOL;
}
curl_close($ch);

// cleanup
@unlink($tmpImg);

?>