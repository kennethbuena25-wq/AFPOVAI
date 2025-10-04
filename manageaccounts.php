<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
</head>
<body class="bg-gray-100 text-gray-800">

<!-- Layout Container -->
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="flex min-h-screen">
  <aside class="w-55 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
      <br> 
	<br>
<br>
<h2 class="text-2xl font-bold">AFPOVAI</h2>
    </div>
<br>
	<h2><strong>MAIN</strong></h2> <br>
    <nav class="flex flex-col gap-4">
      <a href="AD.html" class="hover:text-blue-400">Dashboard</a>
      <a href="vp.html" class="hover:text-blue-400">Vehicle Pass</a>
      <a href="vs.html" class="hover:text-blue-400">Vehicle Sticker</a>
      <a href="vl.html" class="hover:text-blue-400">Vehicle Violation</a>
      <a href="ale.html" class="hover:text-blue-400">Vehicle LogBook</a>
      <a href="a.html" class="hover:text-blue-400">Announcements</a>
    </nav>
<br>
<br>
<br>

	<h2><strong>OTHERS</strong></h2> <br>
    <nav class="flex flex-col gap-4">
      <a href="accounts.html" class="hover:text-blue-400">Accounts</a>
      <a href="MD.html" class="hover:text-blue-400">Master Data </a>
      <a href="vd.html" class="hover:text-blue-400">Vehicle Data </a>
      <a href="report.html" class="hover:text-blue-400">Reports</a>
    </nav>
  </aside>



   
    <main class="flex-1 p-8 space-y-12">

	<div class="flex justify-between items-center mt-4 px-4 relative">
  
  	<div class="flex items-center space-x-2">
    	<input
      	type="text"
      	placeholder="Search..."
      	class="border border-gray-300 px-4 py-2 rounded w-96 focus:outline-none focus:ring-2 focus:ring-blue-400"/>
    	<button class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800 flex items-center space-x-2">


      	<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" 		stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.75 3.75a7.5 7.5 0 0012.9 12.9z" />
      	</svg>
    	</button>
  	</div>

	<div class="relative">
   	 <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-gray-800 font-semibold 	hover:text-blue-600 focus:outline-none">
     	 <span>Hi, Jamie Montenegro </span>
      	<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" 	stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
      </svg>
    	</button>

    <div id="dropdownMenu" class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded shadow-md 	hidden z-50">
      <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Account Settings</a>
      <a href="hp.html" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a>
    </div>
  	</div>
	</div>

    <!-- Title -->
    <h1 class="text-2xl font-bold text-gray-800">ACCOUNTS</h1>

    <!-- Table -->
    <div class="overflow-auto">
      <table class="min-w-full divide-y divide-gray-200 bg-white">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Requested</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Approved</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Options</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <tr>
            <td class="px-6 py-4 font-mono">afpovaimain@gmail.com</td>
            <td class="px-6 py-4">Afpovai Main</td>
            <td class="px-6 py-4">Admin</td>
            <td class="px-6 py-4">May 15, 2025 11:51</td>
            <td class="px-6 py-4">May 15, 2025 12:00</td>
            <td class="px-6 py-4">Account already Activated</td>
          </tr>

          <tr>
            <td class="px-6 py-4 font-mono">philipgenon@gmail.com</td>
            <td class="px-6 py-4">Philip Genon</td>
            <td class="px-6 py-4">User</td>
            <td class="px-6 py-4">May 17, 2025 11:51</td>
            <td class="px-6 py-4">May 18, 2025 12:00</td>
            <td class="px-6 py-4">Account already Activated</td>
          </tr>

          <tr>
            <td class="px-6 py-4 font-mono">angelicamaglana@gmail.com</td>
            <td class="px-6 py-4">Angelica Maglana</td>
            <td class="px-6 py-4">None</td>
            <td class="px-6 py-4">May 10, 2025 6:30</td>
            <td class="px-6 py-4">May 12, 2025 8:00</td>
            <td class="px-6 py-4">
              <button onclick="openModal(this)" class="text-blue-600 hover:underline">Update Role</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>


    <div class="flex justify-between items-center mt-6">
      <span class="text-sm text-gray-600">Page 1 of 5</span>
      <div class="space-x-2">
        <button class="px-3 py-1 border rounded hover:bg-gray-100">&laquo;</button>
        <button class="px-3 py-1 border rounded hover:bg-gray-100">1</button>
        <button class="px-3 py-1 border rounded hover:bg-gray-100">2</button>
        <button class="px-3 py-1 border rounded hover:bg-gray-100">3</button>
        <button class="px-3 py-1 border rounded hover:bg-gray-100">&raquo;</button>
      </div>
    </div>


<div id="roleModal" class="fixed inset-0 z-50 bg-black bg-opacity-50 hidden flex items-center justify-center">
  <div class="bg-white p-6 rounded-lg shadow-lg w-full max-w-md">
    <h2 class="text-xl font-semibold mb-4">Update User Role</h2>
    <input type="hidden" id="modalEmail" />
    <div class="mb-4">
      <label for="roleSelect" class="block text-sm font-medium text-gray-700 mb-1">Select Role</label>
      <select id="roleSelect" class="w-full border border-gray-300 rounded px-3 py-2">
        <option value="Admin">Admin</option>
        <option value="User">User</option>
      </select>
    </div>
    <div class="flex justify-end space-x-2">
      <button onclick="closeModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
      <button onclick="updateRole()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update Role</button>
    </div>
  </div>
</div>


<div id="toast" class="fixed bottom-4 right-4 bg-green-500 text-white px-4 py-3 rounded shadow-lg hidden z-50 transition-all duration-300">
  <span id="toastMessage">Role updated successfully!</span>
</div>


  </main>
</div>

<script>

function openModal(email) {
  document.getElementById('modalEmail').value = email;
  document.getElementById('roleModal').classList.remove('hidden');
}

function closeModal() {
  document.getElementById('roleModal').classList.add('hidden');
}

function updateRole() {
  const email = document.getElementById('modalEmail').value;
  const role = document.getElementById('roleSelect').value;


  console.log(`Updating role for ${email} to ${role}`);

  showToast(`AFPOVAI account successfully activated.`);
  closeModal();
}

function showToast(message) {
  const toast = document.getElementById('toast');
  const toastMsg = document.getElementById('toastMessage');

  toastMsg.textContent = message;
  toast.classList.remove('hidden');


  setTimeout(() => {
    toast.classList.add('hidden');
  }, 3000);
}



  function toggleDropdown() {
    const menu = document.getElementById('dropdownMenu');
    menu.classList.toggle('hidden');
  }

  document.addEventListener('click', function (event) {
    const dropdown = document.getElementById('dropdownMenu');
    const button = event.target.closest('button');
    if (!button || !button.contains(event.target)) {
      if (!event.target.closest('#dropdownMenu')) {
        dropdown.classList.add('hidden');
      }
    }
  });
</script>

</body>
</html>
