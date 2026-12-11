Auth.guard(['branch_operator']);
let payrollStatus = null;
const opMessage = (text, error) => { const node = document.getElementById('operationMessage'); node.textContent = text; node.style.color = error ? 'var(--red)' : 'var(--green)'; };
function money(value) { return '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 }); }
function setStatus(data) {
  payrollStatus = data;
  const checked = Boolean(data.attendance), recorded = Boolean(data.payroll);
  document.getElementById('branchLocationText').textContent = data.branch ? 'Assigned location: ' + data.branch.location_name : '';
  document.getElementById('attendanceText').textContent = checked ? 'Checked in at ' + new Date(data.attendance.checked_in_at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) + '. Verified ' + Math.round(Number(data.attendance.distance_meters)) + ' m from branch.' : 'Use your device location to verify you are at the assigned branch.';
  const attendanceButton = document.getElementById('attendanceButton'); attendanceButton.disabled = checked; attendanceButton.textContent = checked ? 'Attendance recorded' : 'Allow location & check in';
  document.getElementById('payrollText').textContent = recorded ? 'Today’s payroll is recorded as ' + data.payroll.status + ': ' + money(data.payroll.net_pay) + '.' : checked ? 'You can now record one payroll entry for today.' : 'Check in first to enable today’s record.';
  const payrollButton = document.getElementById('recordPayrollButton');
  payrollButton.disabled = recorded;
  payrollButton.textContent = recorded ? 'Payroll recorded today' : 'Record ₱450 daily payroll';
}
async function loadStatus() { try { setStatus(await Api.get('operator/operations.php?action=status')); } catch (error) { opMessage(error.message, true); } }
function locationFromDevice() { return new Promise((resolve, reject) => { if (!navigator.geolocation) return reject(new Error('This device does not support location access.')); navigator.geolocation.getCurrentPosition(resolve, error => reject(new Error(error.code === 1 ? 'Location permission was denied. Enable it in your browser settings.' : 'Unable to get a precise location. Move outside and try again.')), { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }); }); }
async function checkIn() { const button = document.getElementById('attendanceButton'); button.disabled = true; button.textContent = 'Getting location…'; try { const position = await locationFromDevice(); button.textContent = 'Verifying branch…'; const data = await Api.post('operator/operations.php?action=attendance', { latitude: position.coords.latitude, longitude: position.coords.longitude, accuracy_meters: position.coords.accuracy }); opMessage('Attendance recorded at ' + data.location_name + '.'); await loadStatus(); } catch (error) { opMessage(error.message, true); button.disabled = false; button.textContent = 'Allow location & check in'; } }
function openPayrollConfirmation() { if (!payrollStatus || !payrollStatus.attendance) { opMessage('Check in at your assigned branch first. Location attendance is required before today’s payroll can be recorded.', true); document.getElementById('attendanceButton').focus(); return; } const modal = document.getElementById('confirmPayroll'); modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false'); }
function closePayrollConfirmation() { const modal = document.getElementById('confirmPayroll'); modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); }
window.closePayrollConfirmation = closePayrollConfirmation;
async function recordPayroll() { const button = document.getElementById('confirmPayrollButton'); button.disabled = true; button.textContent = 'Recording…'; try { const data = await Api.post('operator/operations.php?action=record_daily_payroll', {}); closePayrollConfirmation(); opMessage('Daily payroll recorded: ' + money(data.daily_rate) + '.'); await loadStatus(); } catch (error) { opMessage(error.message, true); } finally { button.disabled = false; button.textContent = 'Confirm record'; } }
document.addEventListener('DOMContentLoaded', () => { renderSidebar(); document.getElementById('attendanceButton').addEventListener('click', checkIn); document.getElementById('recordPayrollButton').addEventListener('click', openPayrollConfirmation); document.getElementById('confirmPayrollButton').addEventListener('click', recordPayroll); document.getElementById('confirmPayroll').addEventListener('click', event => { if (event.target.id === 'confirmPayroll') closePayrollConfirmation(); }); loadStatus(); });
