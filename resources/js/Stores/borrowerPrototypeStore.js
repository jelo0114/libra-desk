import { computed, reactive, watch } from 'vue';

const STORAGE_KEY = 'libra_desk_prototype_v2';

const offsetDate = (days) => {
    const d = new Date();
    d.setHours(0, 0, 0, 0);
    d.setDate(d.getDate() + days);
    return d.toISOString().slice(0, 10);
};

export const daysBetweenToday = (dateStr) => {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const target = new Date(`${dateStr}T00:00:00`);
    return Math.round((target - today) / (1000 * 60 * 60 * 24));
};

export const formatPeso = (amount) => {
    const num = Number(amount || 0);
    return `₱${num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
};

const nowTimestamp = () => new Date().toISOString().replace('T', ' ').slice(0, 16);

const createInitialState = () => ({
    librarySettings: {
        libraryName: 'Libra Desk Academic Library',
        libraryAddress: '42 University Ave., Quezon City, Metro Manila',
        contactEmail: 'library@libradesk.edu.ph',
        contactNumber: '+63 2 8555 0100',
        maxBorrowLimit: 3,
        borrowDurationDays: 3,
        approvalRequired: true,
        releaseConfirmationRequired: true,
        returnConfirmationRequired: true,
        enableOverdueFines: true,
        overdueFineRatePerDay: 15,
        alerts: {
            borrowingRequests: true,
            returnRequests: true,
            overdueReminders: true,
            lowInventory: true,
        },
    },
    adminProfile: {
        name: 'Administrator',
        adminId: 'ADM-2026-0001',
        username: 'administrator',
        email: 'administrator@libradesk.edu.ph',
        contactNumber: '+63 917 555 0001',
        role: 'Admin',
        status: 'Active',
    },
    borrowerProfile: {
        name: 'Clara Oswald',
        borrowerId: 'LD-2026-0142',
        username: 'clara.oswald',
        email: 'clara.oswald@libradesk.edu.ph',
        contactNumber: '+63 917 555 0142',
        address: '42 University Ave., Quezon City, Metro Manila',
        registrationDate: '2026-01-15',
        status: 'Active',
    },
    borrowers: [
        {
            id: 'LD-2026-0142',
            name: 'Clara Oswald',
            username: 'clara.oswald',
            email: 'clara.oswald@libradesk.edu.ph',
            contactNumber: '+63 917 555 0142',
            address: '42 University Ave., Quezon City, Metro Manila',
            registrationDate: '2026-01-15',
            status: 'Active',
        },
        {
            id: 'LD-2026-0143',
            name: 'Arthur Pendelton',
            username: 'arthur.p',
            email: 'arthur.p@libradesk.edu.ph',
            contactNumber: '+63 918 555 0143',
            address: '18 Katipunan Rd., Quezon City',
            registrationDate: '2026-02-02',
            status: 'Active',
        },
        {
            id: 'LD-2026-0144',
            name: 'Elena Rostova',
            username: 'elena.r',
            email: 'elena.r@libradesk.edu.ph',
            contactNumber: '+63 919 555 0144',
            address: '75 Taft Ave., Manila',
            registrationDate: '2026-03-11',
            status: 'Inactive',
        },
    ],
    categoryRecords: [
        { id: 'CAT-01', name: 'Academic & Research', description: 'Research methodology, typography, and scholarly references.', createdAt: '2026-01-05', status: 'Active' },
        { id: 'CAT-02', name: 'Computer Science', description: 'Software architecture, distributed systems, and algorithms.', createdAt: '2026-01-05', status: 'Active' },
        { id: 'CAT-03', name: 'Literature', description: 'Classic and contemporary literary works.', createdAt: '2026-01-06', status: 'Active' },
        { id: 'CAT-04', name: 'History', description: 'World history, civilizations, and archival studies.', createdAt: '2026-01-06', status: 'Active' },
        { id: 'CAT-05', name: 'Philosophy', description: 'Classical philosophy, ethics, and logic.', createdAt: '2026-01-07', status: 'Active' },
    ],
    categories: [
        'Academic & Research',
        'Computer Science',
        'Literature',
        'History',
        'Philosophy',
    ],
    books: [
        {
            id: 1,
            title: 'Clean Architecture',
            author: 'Robert C. Martin',
            isbn: '978-0134494166',
            category: 'Computer Science',
            publisher: 'Pearson',
            publishedYear: 2017,
            edition: '1st',
            language: 'English',
            shelfLocation: 'CS-A12',
            totalCopies: 4,
            availableCopies: 2,
            status: 'Available',
            coverColor: '#1B4332',
            coverImage: null,
            description: 'A practical guide to software structure and design principles for maintainable systems.',
            isRecommended: true,
            isRecentlyAdded: false,
        },
        {
            id: 2,
            title: 'The Elements of Typographic Style',
            author: 'Robert Bringhurst',
            isbn: '978-0881792126',
            category: 'Academic & Research',
            publisher: 'Hartley & Marks',
            publishedYear: 2012,
            edition: '4th',
            language: 'English',
            shelfLocation: 'AR-B04',
            totalCopies: 3,
            availableCopies: 1,
            status: 'Available',
            coverColor: '#2D6A4F',
            coverImage: null,
            description: 'Classic reference on typography, page proportions, and editorial clarity.',
            isRecommended: true,
            isRecentlyAdded: true,
        },
        {
            id: 3,
            title: 'Designing Data-Intensive Applications',
            author: 'Martin Kleppmann',
            isbn: '978-1449373320',
            category: 'Computer Science',
            publisher: "O'Reilly Media",
            publishedYear: 2017,
            edition: '1st',
            language: 'English',
            shelfLocation: 'CS-C08',
            totalCopies: 3,
            availableCopies: 0,
            status: 'Unavailable',
            coverColor: '#40916C',
            coverImage: null,
            description: 'Deep dive into the principles of scalable, reliable, and maintainable data systems.',
            isRecommended: false,
            isRecentlyAdded: false,
        },
        {
            id: 4,
            title: 'Meditations',
            author: 'Marcus Aurelius',
            isbn: '978-0140449334',
            category: 'Philosophy',
            publisher: 'Penguin Classics',
            publishedYear: 2006,
            edition: 'Revised',
            language: 'English',
            shelfLocation: 'PH-A02',
            totalCopies: 5,
            availableCopies: 3,
            status: 'Available',
            coverColor: '#1B4332',
            coverImage: null,
            description: 'Personal reflections on Stoic philosophy, duty, and intellectual discipline.',
            isRecommended: true,
            isRecentlyAdded: false,
        },
        {
            id: 5,
            title: 'Sapiens: A Brief History of Humankind',
            author: 'Yuval Noah Harari',
            isbn: '978-0062316110',
            category: 'History',
            publisher: 'Harper',
            publishedYear: 2015,
            edition: '1st',
            language: 'English',
            shelfLocation: 'HS-D11',
            totalCopies: 4,
            availableCopies: 2,
            status: 'Available',
            coverColor: '#2D6A4F',
            coverImage: null,
            description: 'An exploration of human history from the Stone Age to the modern era.',
            isRecommended: false,
            isRecentlyAdded: true,
        },
        {
            id: 6,
            title: 'The Name of the Rose',
            author: 'Umberto Eco',
            isbn: '978-0544176560',
            category: 'Literature',
            publisher: 'Mariner Books',
            publishedYear: 1980,
            edition: 'Reprint',
            language: 'English',
            shelfLocation: 'LT-B09',
            totalCopies: 2,
            availableCopies: 1,
            status: 'Available',
            coverColor: '#40916C',
            coverImage: null,
            description: 'A historical mystery set in a fourteenth-century monastery library.',
            isRecommended: true,
            isRecentlyAdded: true,
        },
        {
            id: 7,
            title: 'Research Design: Qualitative, Quantitative, and Mixed Methods',
            author: 'John W. Creswell',
            isbn: '978-1506386706',
            category: 'Academic & Research',
            publisher: 'SAGE Publications',
            publishedYear: 2018,
            edition: '5th',
            language: 'English',
            shelfLocation: 'AR-A01',
            totalCopies: 3,
            availableCopies: 2,
            status: 'Available',
            coverColor: '#1B4332',
            coverImage: null,
            description: 'Comprehensive framework for planning and conducting academic research.',
            isRecommended: false,
            isRecentlyAdded: true,
        },
    ],
    borrowingRequests: [
        {
            id: 'REQ-1001',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookId: 6,
            bookTitle: 'The Name of the Rose',
            requestDate: offsetDate(-1),
            status: 'Pending',
            notes: 'Awaiting librarian approval.',
        },
        {
            id: 'REQ-1000',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookId: 2,
            bookTitle: 'The Elements of Typographic Style',
            requestDate: offsetDate(-4),
            status: 'Approved',
            notes: 'Approved for pickup at the circulation desk.',
        },
        {
            id: 'REQ-0998',
            borrowerId: 'LD-2026-0143',
            borrowerName: 'Arthur Pendelton',
            bookId: 3,
            bookTitle: 'Designing Data-Intensive Applications',
            requestDate: offsetDate(-7),
            status: 'Rejected',
            notes: 'All copies currently checked out.',
        },
    ],
    activeBorrowings: [
        {
            id: 'BRW-2001',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookId: 1,
            bookTitle: 'Clean Architecture',
            author: 'Robert C. Martin',
            borrowedDate: offsetDate(-2),
            dueDate: offsetDate(1),
            status: 'Due Soon',
        },
        {
            id: 'BRW-2002',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookId: 4,
            bookTitle: 'Meditations',
            author: 'Marcus Aurelius',
            borrowedDate: offsetDate(-5),
            dueDate: offsetDate(-2),
            status: 'Overdue',
        },
    ],
    returnRequests: [
        {
            id: 'RET-3001',
            borrowingId: 'BRW-1995',
            borrowerId: 'LD-2026-0143',
            borrowerName: 'Arthur Pendelton',
            bookId: 5,
            bookTitle: 'Sapiens: A Brief History of Humankind',
            borrowedDate: offsetDate(-10),
            dueDate: offsetDate(-7),
            requestDate: offsetDate(-6),
            status: 'Confirmed',
            notes: 'Returned in good condition.',
        },
    ],
    borrowingHistory: [
        {
            id: 'TXN-9001',
            borrowerId: 'LD-2026-0143',
            borrowerName: 'Arthur Pendelton',
            bookTitle: 'Sapiens: A Brief History of Humankind',
            borrowedDate: offsetDate(-10),
            dueDate: offsetDate(-7),
            returnedDate: offsetDate(-7),
            fineAmount: 0,
            status: 'Returned',
        },
        {
            id: 'TXN-8994',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookTitle: 'Research Design: Qualitative, Quantitative, and Mixed Methods',
            borrowedDate: offsetDate(-20),
            dueDate: offsetDate(-17),
            returnedDate: offsetDate(-15),
            fineAmount: 30,
            status: 'Returned Late',
        },
    ],
    fines: [
        {
            id: 'FINE-4001',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookTitle: 'Meditations',
            overdueDays: 2,
            fineRate: 15,
            fineAmount: 30,
            paymentStatus: 'Unpaid',
            paymentDate: null,
        },
        {
            id: 'FINE-3998',
            borrowerId: 'LD-2026-0142',
            borrowerName: 'Clara Oswald',
            bookTitle: 'Research Design: Qualitative, Quantitative, and Mixed Methods',
            overdueDays: 2,
            fineRate: 15,
            fineAmount: 30,
            paymentStatus: 'Paid',
            paymentDate: offsetDate(-15),
        },
    ],
    notifications: [
        {
            id: 'NOTIF-1',
            title: 'Book Due Soon',
            message: '"Clean Architecture" is due tomorrow. Please prepare to return it on time.',
            date: offsetDate(0),
            read: false,
            type: 'warning',
        },
        {
            id: 'NOTIF-2',
            title: 'Overdue Reminder',
            message: '"Meditations" is 2 days overdue. Current accrued fine: ₱30.00.',
            date: offsetDate(-1),
            read: false,
            type: 'danger',
        },
        {
            id: 'NOTIF-3',
            title: 'Borrowing Request Approved',
            message: 'Your request for "The Elements of Typographic Style" has been approved.',
            date: offsetDate(-3),
            read: true,
            type: 'success',
        },
    ],
    adminNotifications: [
        {
            id: 'ANOT-1',
            title: 'New Borrowing Request',
            message: 'Clara Oswald requested "The Name of the Rose" (REQ-1001).',
            date: offsetDate(-1),
            read: false,
            category: 'New Borrowing Requests',
        },
        {
            id: 'ANOT-2',
            title: 'Overdue Book Alert',
            message: '"Meditations" borrowed by Clara Oswald is 2 days overdue.',
            date: offsetDate(0),
            read: false,
            category: 'Overdue Book Alerts',
        },
        {
            id: 'ANOT-3',
            title: 'Low Book Availability',
            message: '"Designing Data-Intensive Applications" has 0 available copies.',
            date: offsetDate(-2),
            read: true,
            category: 'Low Book Availability',
        },
    ],
    activityLogs: [
        {
            id: 'LOG-5001',
            user: 'Administrator',
            role: 'Admin',
            module: 'Borrowing Requests',
            action: 'Borrowing Approved',
            description: 'Approved request REQ-1000 for Clara Oswald.',
            timestamp: `${offsetDate(-4)} 10:15`,
        },
        {
            id: 'LOG-5002',
            user: 'Administrator',
            role: 'Admin',
            module: 'Return Requests',
            action: 'Return Confirmed',
            description: 'Confirmed return RET-3001 for Arthur Pendelton.',
            timestamp: `${offsetDate(-6)} 14:30`,
        },
        {
            id: 'LOG-5003',
            user: 'Administrator',
            role: 'Admin',
            module: 'Fines',
            action: 'Fine Payment Recorded',
            description: 'Recorded ₱30.00 payment for FINE-3998.',
            timestamp: `${offsetDate(-15)} 09:45`,
        },
    ],
});

const loadState = () => {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (raw) return JSON.parse(raw);
    } catch {
        // Ignore storage errors
    }
    return createInitialState();
};

const state = reactive(loadState());
const toasts = reactive([]);

watch(
    () => state,
    (val) => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(val));
        } catch {
            // Ignore storage errors
        }
    },
    { deep: true }
);

export const pushToast = (message, type = 'success') => {
    const id = Date.now() + Math.random();
    toasts.push({ id, message, type });
    setTimeout(() => {
        const idx = toasts.findIndex((t) => t.id === id);
        if (idx !== -1) toasts.splice(idx, 1);
    }, 3500);
};

export const dismissToast = (id) => {
    const idx = toasts.findIndex((t) => t.id === id);
    if (idx !== -1) toasts.splice(idx, 1);
};

const logActivity = (module, action, description) => {
    state.activityLogs.unshift({
        id: `LOG-${5004 + state.activityLogs.length}`,
        user: state.adminProfile.name,
        role: 'Admin',
        module,
        action,
        description,
        timestamp: nowTimestamp(),
    });
};

export const useBorrowerPrototype = () => {
    const computedBorrowings = computed(() =>
        state.activeBorrowings
            .filter((b) => b.borrowerId === state.borrowerProfile.borrowerId)
            .map((item) => {
                const remaining = daysBetweenToday(item.dueDate);
                let derivedStatus = item.status;
                if (item.status !== 'Return Pending') {
                    if (remaining < 0) derivedStatus = 'Overdue';
                    else if (remaining === 0) derivedStatus = 'Due Today';
                    else if (remaining <= 1) derivedStatus = 'Due Soon';
                    else derivedStatus = 'Borrowed';
                }
                return {
                    ...item,
                    remainingDays: remaining,
                    overdueDays: remaining < 0 ? Math.abs(remaining) : 0,
                    status: derivedStatus,
                };
            })
    );

    const reservedRequestsCount = computed(
        () =>
            state.borrowingRequests.filter(
                (r) =>
                    r.borrowerId === state.borrowerProfile.borrowerId &&
                    (r.status === 'Pending' || r.status === 'Approved')
            ).length
    );

    const borrowCapacityUsed = computed(
        () => computedBorrowings.value.length + reservedRequestsCount.value
    );

    const remainingCapacity = computed(() =>
        Math.max(0, state.librarySettings.maxBorrowLimit - borrowCapacityUsed.value)
    );

    const limitReached = computed(() => remainingCapacity.value <= 0);

    const summaryStats = computed(() => ({
        borrowedBooks: computedBorrowings.value.length,
        pendingRequests: state.borrowingRequests.filter(
            (r) => r.borrowerId === state.borrowerProfile.borrowerId && r.status === 'Pending'
        ).length,
        returnedBooks: state.borrowingHistory.filter(
            (h) => h.borrowerId === state.borrowerProfile.borrowerId
        ).length,
        overdueBooks: computedBorrowings.value.filter((b) => b.status === 'Overdue').length,
        unpaidFines: state.fines
            .filter((f) => f.borrowerId === state.borrowerProfile.borrowerId && f.paymentStatus === 'Unpaid')
            .reduce((sum, f) => sum + Number(f.fineAmount), 0),
    }));

    const unreadNotificationsCount = computed(
        () => state.notifications.filter((n) => !n.read).length
    );

    const hasActiveBookTransaction = (bookId) => {
        const inBorrowings = computedBorrowings.value.some((b) => b.bookId === bookId);
        const inRequests = state.borrowingRequests.some(
            (r) =>
                r.borrowerId === state.borrowerProfile.borrowerId &&
                r.bookId === bookId &&
                (r.status === 'Pending' || r.status === 'Approved')
        );
        return inBorrowings || inRequests;
    };

    const requestToBorrow = (bookId) => {
        if (state.borrowerProfile.status !== 'Active') {
            pushToast('Inactive accounts cannot submit borrowing requests.', 'danger');
            return false;
        }
        const book = state.books.find((b) => b.id === bookId);
        if (!book || book.availableCopies <= 0) {
            pushToast('This book is currently unavailable.', 'danger');
            return false;
        }
        if (hasActiveBookTransaction(bookId)) {
            pushToast('You already have an active request or borrowing for this book.', 'warning');
            return false;
        }
        if (limitReached.value) {
            pushToast('Borrowing limit of 3 books reached.', 'danger');
            return false;
        }

        const newId = `REQ-${1002 + state.borrowingRequests.length}`;
        state.borrowingRequests.unshift({
            id: newId,
            borrowerId: state.borrowerProfile.borrowerId,
            borrowerName: state.borrowerProfile.name,
            bookId: book.id,
            bookTitle: book.title,
            requestDate: offsetDate(0),
            status: 'Pending',
            notes: 'Awaiting librarian approval.',
        });

        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Borrowing Request Submitted',
            message: `Your request (${newId}) for "${book.title}" is pending admin approval.`,
            date: offsetDate(0),
            read: false,
            type: 'info',
        });

        state.adminNotifications.unshift({
            id: `ANOT-${Date.now()}`,
            title: 'New Borrowing Request',
            message: `${state.borrowerProfile.name} requested "${book.title}" (${newId}).`,
            date: offsetDate(0),
            read: false,
            category: 'New Borrowing Requests',
        });

        pushToast(`Borrow request submitted for "${book.title}".`, 'success');
        return true;
    };

    const cancelBorrowRequest = (requestId) => {
        const req = state.borrowingRequests.find((r) => r.id === requestId);
        if (!req || req.status !== 'Pending') return;
        req.status = 'Cancelled';
        req.notes = 'Cancelled by borrower.';
        pushToast(`Request ${requestId} cancelled.`, 'info');
    };

    const requestReturn = (borrowingId) => {
        const borrowing = state.activeBorrowings.find((b) => b.id === borrowingId);
        if (!borrowing || borrowing.status === 'Return Pending') return;

        borrowing.status = 'Return Pending';
        const retId = `RET-${3002 + state.returnRequests.length}`;
        state.returnRequests.unshift({
            id: retId,
            borrowingId: borrowing.id,
            borrowerId: borrowing.borrowerId,
            borrowerName: borrowing.borrowerName,
            bookId: borrowing.bookId,
            bookTitle: borrowing.bookTitle,
            borrowedDate: borrowing.borrowedDate,
            dueDate: borrowing.dueDate,
            requestDate: offsetDate(0),
            status: 'Pending',
            notes: 'Pending librarian inspection & confirmation.',
        });

        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Return Request Submitted',
            message: `Return request (${retId}) for "${borrowing.bookTitle}" is awaiting admin confirmation.`,
            date: offsetDate(0),
            read: false,
            type: 'info',
        });

        state.adminNotifications.unshift({
            id: `ANOT-${Date.now()}`,
            title: 'New Return Request',
            message: `${borrowing.borrowerName} submitted return request (${retId}) for "${borrowing.bookTitle}".`,
            date: offsetDate(0),
            read: false,
            category: 'New Return Requests',
        });

        pushToast(`Return request submitted for "${borrowing.bookTitle}".`, 'success');
    };

    const cancelReturnRequest = (returnRequestId) => {
        const ret = state.returnRequests.find((r) => r.id === returnRequestId);
        if (!ret || ret.status !== 'Pending') return;

        ret.status = 'Rejected';
        ret.notes = 'Cancelled by borrower.';
        const borrowing = state.activeBorrowings.find((b) => b.id === ret.borrowingId);
        if (borrowing) {
            const remaining = daysBetweenToday(borrowing.dueDate);
            borrowing.status = remaining < 0 ? 'Overdue' : remaining <= 1 ? 'Due Soon' : 'Borrowed';
        }
        pushToast(`Return request ${returnRequestId} cancelled.`, 'info');
    };

    const markNotificationRead = (id) => {
        const n = state.notifications.find((item) => item.id === id);
        if (n) n.read = true;
    };

    const markAllNotificationsRead = () => {
        state.notifications.forEach((n) => {
            n.read = true;
        });
        pushToast('All notifications marked as read.', 'success');
    };

    const deleteNotification = (id) => {
        const idx = state.notifications.findIndex((item) => item.id === id);
        if (idx !== -1) state.notifications.splice(idx, 1);
    };

    const updateProfile = (payload) => {
        state.borrowerProfile.name = payload.name;
        state.borrowerProfile.email = payload.email;
        state.borrowerProfile.contactNumber = payload.contactNumber;
        state.borrowerProfile.address = payload.address;
        pushToast('Profile updated in prototype state.', 'success');
    };

    const resetPrototypeData = () => {
        const fresh = createInitialState();
        Object.keys(fresh).forEach((key) => {
            state[key] = fresh[key];
        });
        pushToast('Prototype data reset to defaults.', 'info');
    };

    return {
        state,
        toasts,
        computedBorrowings,
        borrowCapacityUsed,
        remainingCapacity,
        limitReached,
        summaryStats,
        unreadNotificationsCount,
        hasActiveBookTransaction,
        requestToBorrow,
        cancelBorrowRequest,
        requestReturn,
        cancelReturnRequest,
        markNotificationRead,
        markAllNotificationsRead,
        deleteNotification,
        updateProfile,
        resetPrototypeData,
    };
};

export const useAdminPrototype = () => {
    const allComputedBorrowings = computed(() =>
        state.activeBorrowings.map((item) => {
            const remaining = daysBetweenToday(item.dueDate);
            let derivedStatus = item.status;
            if (item.status !== 'Return Pending') {
                if (remaining < 0) derivedStatus = 'Overdue';
                else if (remaining === 0) derivedStatus = 'Due Today';
                else if (remaining <= 1) derivedStatus = 'Due Soon';
                else derivedStatus = 'Borrowed';
            }
            return {
                ...item,
                remainingDays: remaining,
                overdueDays: remaining < 0 ? Math.abs(remaining) : 0,
                estimatedFine: remaining < 0 ? Math.abs(remaining) * state.librarySettings.overdueFineRatePerDay : 0,
                status: derivedStatus,
            };
        })
    );

    const adminUnreadCount = computed(
        () => state.adminNotifications.filter((n) => !n.read).length
    );

    const pendingRequestsCount = computed(
        () => state.borrowingRequests.filter((r) => r.status === 'Pending').length
    );

    const pendingReturnsCount = computed(
        () => state.returnRequests.filter((r) => r.status === 'Pending').length
    );

    const adminSummary = computed(() => ({
        totalBooks: state.books.length,
        availableBooks: state.books.filter((b) => b.availableCopies > 0).length,
        borrowedBooks: state.activeBorrowings.length,
        overdueBooks: allComputedBorrowings.value.filter((b) => b.status === 'Overdue').length,
        totalBorrowers: state.borrowers.length,
        pendingBorrowingRequests: pendingRequestsCount.value,
        pendingReturnRequests: pendingReturnsCount.value,
        outstandingFines: state.fines
            .filter((f) => f.paymentStatus === 'Unpaid')
            .reduce((sum, f) => sum + Number(f.fineAmount), 0),
    }));

    const borrowerCapacityFor = (borrowerId) => {
        const active = state.activeBorrowings.filter((b) => b.borrowerId === borrowerId).length;
        const reserved = state.borrowingRequests.filter(
            (r) => r.borrowerId === borrowerId && (r.status === 'Pending' || r.status === 'Approved')
        ).length;
        return active + reserved;
    };

    const addBook = (payload) => {
        const newBook = {
            ...payload,
            id: Math.max(0, ...state.books.map((b) => b.id)) + 1,
            availableCopies: Number(payload.totalCopies),
            totalCopies: Number(payload.totalCopies),
            status: Number(payload.totalCopies) > 0 ? payload.status || 'Available' : 'Unavailable',
            coverColor: '#1B4332',
            isRecommended: false,
            isRecentlyAdded: true,
        };
        state.books.unshift(newBook);
        logActivity('Books', 'Book Created', `Added "${newBook.title}" (ISBN: ${newBook.isbn}).`);
        pushToast(`Book "${newBook.title}" added.`, 'success');
    };

    const updateBook = (bookId, payload) => {
        const book = state.books.find((b) => b.id === bookId);
        if (!book) return;
        const borrowedCount = book.totalCopies - book.availableCopies;
        const nextTotal = Math.max(borrowedCount, Number(payload.totalCopies));
        Object.assign(book, payload, {
            totalCopies: nextTotal,
            availableCopies: nextTotal - borrowedCount,
            status: nextTotal - borrowedCount > 0 ? 'Available' : 'Unavailable',
        });
        logActivity('Books', 'Book Updated', `Updated "${book.title}".`);
        pushToast(`Book "${book.title}" updated.`, 'success');
    };

    const deleteBook = (bookId) => {
        const hasActive = state.activeBorrowings.some((b) => b.bookId === bookId);
        const hasPending = state.borrowingRequests.some(
            (r) => r.bookId === bookId && (r.status === 'Pending' || r.status === 'Approved')
        );
        if (hasActive || hasPending) {
            pushToast('Cannot delete a book with active borrowings or pending/approved requests.', 'danger');
            return false;
        }
        const idx = state.books.findIndex((b) => b.id === bookId);
        if (idx !== -1) {
            const [removed] = state.books.splice(idx, 1);
            logActivity('Books', 'Book Deleted', `Deleted "${removed.title}".`);
            pushToast(`Book "${removed.title}" deleted.`, 'info');
        }
        return true;
    };

    const addCategory = (payload) => {
        const id = `CAT-${String(state.categoryRecords.length + 1).padStart(2, '0')}`;
        state.categoryRecords.push({
            id,
            name: payload.name,
            description: payload.description,
            createdAt: offsetDate(0),
            status: payload.status || 'Active',
        });
        if (!state.categories.includes(payload.name)) {
            state.categories.push(payload.name);
        }
        logActivity('Categories', 'Category Created', `Created category "${payload.name}".`);
        pushToast(`Category "${payload.name}" added.`, 'success');
    };

    const updateCategory = (catId, payload) => {
        const cat = state.categoryRecords.find((c) => c.id === catId);
        if (!cat) return;
        const oldName = cat.name;
        cat.name = payload.name;
        cat.description = payload.description;
        cat.status = payload.status;
        state.books.forEach((b) => {
            if (b.category === oldName) b.category = payload.name;
        });
        state.categories = state.categoryRecords.map((c) => c.name);
        pushToast(`Category "${cat.name}" updated.`, 'success');
    };

    const deleteCategory = (catId) => {
        const cat = state.categoryRecords.find((c) => c.id === catId);
        if (!cat) return false;
        const inUse = state.books.some((b) => b.category === cat.name);
        if (inUse) {
            pushToast('Cannot delete a category that contains existing books.', 'danger');
            return false;
        }
        state.categoryRecords = state.categoryRecords.filter((c) => c.id !== catId);
        state.categories = state.categoryRecords.map((c) => c.name);
        pushToast(`Category "${cat.name}" deleted.`, 'info');
        return true;
    };

    const updateBorrower = (borrowerId, payload) => {
        const b = state.borrowers.find((x) => x.id === borrowerId);
        if (!b) return;
        Object.assign(b, payload);
        if (borrowerId === state.borrowerProfile.borrowerId) {
            Object.assign(state.borrowerProfile, payload);
        }
        logActivity('Borrowers', 'Account Status Updated', `Updated borrower ${b.name}.`);
        pushToast(`Borrower "${b.name}" updated.`, 'success');
    };

    const toggleBorrowerStatus = (borrowerId) => {
        const b = state.borrowers.find((x) => x.id === borrowerId);
        if (!b) return;
        b.status = b.status === 'Active' ? 'Inactive' : 'Active';
        if (borrowerId === state.borrowerProfile.borrowerId) {
            state.borrowerProfile.status = b.status;
        }
        logActivity('Borrowers', 'Account Status Updated', `${b.name} set to ${b.status}.`);
        pushToast(`${b.name} is now ${b.status}.`, 'info');
    };

    const approveBorrowRequest = (requestId) => {
        const req = state.borrowingRequests.find((r) => r.id === requestId);
        if (!req || req.status !== 'Pending') return;
        req.status = 'Approved';
        req.notes = 'Approved for release at circulation desk.';
        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Borrowing Request Approved',
            message: `Your request (${req.id}) for "${req.bookTitle}" has been approved.`,
            date: offsetDate(0),
            read: false,
            type: 'success',
        });
        logActivity('Borrowing Requests', 'Borrowing Approved', `Approved ${req.id} (${req.bookTitle}).`);
        pushToast(`Request ${req.id} approved.`, 'success');
    };

    const rejectBorrowRequest = (requestId, reason) => {
        const req = state.borrowingRequests.find((r) => r.id === requestId);
        if (!req || (req.status !== 'Pending' && req.status !== 'Approved')) return;
        req.status = 'Rejected';
        req.notes = reason || 'Rejected by administrator.';
        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Borrowing Request Rejected',
            message: `Your request (${req.id}) for "${req.bookTitle}" was rejected. Reason: ${req.notes}`,
            date: offsetDate(0),
            read: false,
            type: 'danger',
        });
        logActivity('Borrowing Requests', 'Borrowing Rejected', `Rejected ${req.id}: ${req.notes}`);
        pushToast(`Request ${req.id} rejected.`, 'info');
    };

    const confirmBookRelease = (requestId) => {
        const req = state.borrowingRequests.find((r) => r.id === requestId);
        if (!req || req.status !== 'Approved') return;

        const book = state.books.find((b) => b.id === req.bookId);
        if (!book || book.availableCopies <= 0) {
            pushToast('Insufficient available inventory to release this book.', 'danger');
            return;
        }

        const activeCount = state.activeBorrowings.filter((b) => b.borrowerId === req.borrowerId).length;
        if (activeCount >= state.librarySettings.maxBorrowLimit) {
            pushToast('Borrower has reached maximum active borrowing capacity.', 'danger');
            return;
        }

        book.availableCopies -= 1;
        if (book.availableCopies === 0) book.status = 'Unavailable';

        req.status = 'Released';
        req.notes = `Released on ${offsetDate(0)}.`;

        const duration = Number(state.librarySettings.borrowDurationDays || 3);
        const brwId = `BRW-${2003 + state.activeBorrowings.length}`;
        state.activeBorrowings.unshift({
            id: brwId,
            borrowerId: req.borrowerId,
            borrowerName: req.borrowerName,
            bookId: book.id,
            bookTitle: book.title,
            author: book.author,
            borrowedDate: offsetDate(0),
            dueDate: offsetDate(duration),
            status: 'Borrowed',
        });

        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Book Released',
            message: `"${book.title}" has been released to you (${brwId}). Due on ${offsetDate(duration)}.`,
            date: offsetDate(0),
            read: false,
            type: 'success',
        });

        logActivity('Borrowing Requests', 'Book Released', `Released "${book.title}" (${brwId}) to ${req.borrowerName}.`);
        pushToast(`Book released (${brwId}).`, 'success');
    };

    const confirmReturnRequest = (returnRequestId) => {
        const ret = state.returnRequests.find((r) => r.id === returnRequestId);
        if (!ret || ret.status !== 'Pending') return;

        ret.status = 'Confirmed';
        ret.notes = `Confirmed on ${offsetDate(0)}.`;

        const borrowingIdx = state.activeBorrowings.findIndex((b) => b.id === ret.borrowingId);
        let overdueDays = 0;
        let fineAmount = 0;
        let borrowedDate = ret.borrowedDate || offsetDate(-3);
        let dueDate = ret.dueDate || offsetDate(0);

        if (borrowingIdx !== -1) {
            const borrowing = state.activeBorrowings[borrowingIdx];
            borrowedDate = borrowing.borrowedDate;
            dueDate = borrowing.dueDate;
            const remaining = daysBetweenToday(borrowing.dueDate);
            overdueDays = remaining < 0 ? Math.abs(remaining) : 0;
            if (overdueDays > 0 && state.librarySettings.enableOverdueFines) {
                fineAmount = overdueDays * Number(state.librarySettings.overdueFineRatePerDay);
                state.fines.unshift({
                    id: `FINE-${4002 + state.fines.length}`,
                    borrowerId: borrowing.borrowerId,
                    borrowerName: borrowing.borrowerName,
                    bookTitle: borrowing.bookTitle,
                    overdueDays,
                    fineRate: state.librarySettings.overdueFineRatePerDay,
                    fineAmount,
                    paymentStatus: 'Unpaid',
                    paymentDate: null,
                });
            }
            state.activeBorrowings.splice(borrowingIdx, 1);
        }

        const book = state.books.find((b) => b.id === ret.bookId);
        if (book) {
            book.availableCopies = Math.min(book.totalCopies, book.availableCopies + 1);
            if (book.availableCopies > 0) book.status = 'Available';
        }

        state.borrowingHistory.unshift({
            id: `TXN-${9002 + state.borrowingHistory.length}`,
            borrowerId: ret.borrowerId,
            borrowerName: ret.borrowerName,
            bookTitle: ret.bookTitle,
            borrowedDate,
            dueDate,
            returnedDate: offsetDate(0),
            fineAmount,
            status: overdueDays > 0 ? 'Returned Late' : 'Returned',
        });

        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Return Confirmed',
            message: `Your return of "${ret.bookTitle}" has been confirmed.${fineAmount > 0 ? ` Fine assessed: ${formatPeso(fineAmount)}.` : ''}`,
            date: offsetDate(0),
            read: false,
            type: 'success',
        });

        logActivity('Return Requests', 'Return Confirmed', `Confirmed return ${ret.id} for "${ret.bookTitle}".`);
        pushToast(`Return ${ret.id} confirmed.`, 'success');
    };

    const rejectReturnRequest = (returnRequestId, reason) => {
        const ret = state.returnRequests.find((r) => r.id === returnRequestId);
        if (!ret || ret.status !== 'Pending') return;
        ret.status = 'Rejected';
        ret.notes = reason || 'Return rejected.';
        const borrowing = state.activeBorrowings.find((b) => b.id === ret.borrowingId);
        if (borrowing) {
            const remaining = daysBetweenToday(borrowing.dueDate);
            borrowing.status = remaining < 0 ? 'Overdue' : remaining <= 1 ? 'Due Soon' : 'Borrowed';
        }
        pushToast(`Return request ${returnRequestId} rejected.`, 'info');
    };

    const sendBorrowingReminder = (borrowing) => {
        state.notifications.unshift({
            id: `NOTIF-${Date.now()}`,
            title: 'Due Date Reminder',
            message: `Reminder: "${borrowing.bookTitle}" is due on ${borrowing.dueDate}.`,
            date: offsetDate(0),
            read: false,
            type: 'warning',
        });
        pushToast(`Simulated reminder sent to ${borrowing.borrowerName}.`, 'success');
    };

    const recordFinePayment = (fineId) => {
        const fine = state.fines.find((f) => f.id === fineId);
        if (!fine || fine.paymentStatus === 'Paid') return;
        fine.paymentStatus = 'Paid';
        fine.paymentDate = offsetDate(0);
        logActivity('Fines', 'Fine Payment Recorded', `Recorded ${formatPeso(fine.fineAmount)} payment for ${fine.id}.`);
        pushToast(`Payment recorded for ${fine.id}.`, 'success');
    };

    const markAdminNotificationRead = (id) => {
        const n = state.adminNotifications.find((x) => x.id === id);
        if (n) n.read = true;
    };

    const markAllAdminNotificationsRead = () => {
        state.adminNotifications.forEach((n) => {
            n.read = true;
        });
        pushToast('All admin notifications marked as read.', 'success');
    };

    const deleteAdminNotification = (id) => {
        const idx = state.adminNotifications.findIndex((x) => x.id === id);
        if (idx !== -1) state.adminNotifications.splice(idx, 1);
    };

    const saveLibrarySettings = (payload) => {
        Object.assign(state.librarySettings, payload);
        logActivity('Settings', 'Settings Updated', 'Updated library system settings.');
        pushToast('System settings saved.', 'success');
    };

    const resetPrototypeData = () => {
        const fresh = createInitialState();
        Object.keys(fresh).forEach((key) => {
            state[key] = fresh[key];
        });
        pushToast('Prototype data reset to defaults.', 'info');
    };

    return {
        state,
        toasts,
        allComputedBorrowings,
        adminUnreadCount,
        pendingRequestsCount,
        pendingReturnsCount,
        adminSummary,
        borrowerCapacityFor,
        addBook,
        updateBook,
        deleteBook,
        addCategory,
        updateCategory,
        deleteCategory,
        updateBorrower,
        toggleBorrowerStatus,
        approveBorrowRequest,
        rejectBorrowRequest,
        confirmBookRelease,
        confirmReturnRequest,
        rejectReturnRequest,
        sendBorrowingReminder,
        recordFinePayment,
        markAdminNotificationRead,
        markAllAdminNotificationsRead,
        deleteAdminNotification,
        saveLibrarySettings,
        resetPrototypeData,
    };
};
