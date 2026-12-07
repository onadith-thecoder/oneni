import { Routes, Route } from 'react-router-dom'
import Layout from './components/Layout.jsx'
import RequireAuth from './components/RequireAuth.jsx'
import RequireRole from './components/RequireRole.jsx'
import { appPages } from './lib/nav.js'
import About from './pages/About.jsx'
import AccountStatus from './pages/AccountStatus.jsx'
import AppHome from './pages/AppHome.jsx'
import ComingSoon from './pages/ComingSoon.jsx'
import Contact from './pages/Contact.jsx'
import ContactRequests from './pages/ContactRequests.jsx'
import PublicDashboard from './pages/PublicDashboard.jsx'
import PublicPostPage from './pages/PublicPostPage.jsx'
import Developer from './pages/Developer.jsx'
import AdminNews from './pages/admin/News.jsx'
import AdminReports from './pages/admin/Reports.jsx'
import AdminReviews from './pages/admin/Reviews.jsx'
import AdminUsers from './pages/admin/Users.jsx'
import AdminVerifications from './pages/admin/Verifications.jsx'
import ReviewApplicant from './pages/admin/ReviewApplicant.jsx'
import EditPost from './pages/EditPost.jsx'
import EmailVerified from './pages/EmailVerified.jsx'
import ForgotPassword from './pages/ForgotPassword.jsx'
import GuardianConsent from './pages/GuardianConsent.jsx'
import Design from './pages/Design.jsx'
import Home from './pages/Home.jsx'
import Login from './pages/Login.jsx'
import NewPost from './pages/NewPost.jsx'
import PostPage from './pages/PostPage.jsx'
import MyAccount from './pages/MyAccount.jsx'
import News from './pages/News.jsx'
import NewsDetail from './pages/NewsDetail.jsx'
import NotFound from './pages/NotFound.jsx'
import Privacy from './pages/Privacy.jsx'
import Register from './pages/Register.jsx'
import ResetPassword from './pages/ResetPassword.jsx'
import ReviewPlatform from './pages/ReviewPlatform.jsx'
import RoomPage from './pages/RoomPage.jsx'
import Rooms from './pages/Rooms.jsx'
import Vision from './pages/Vision.jsx'

// Pages that are built so far. Everything else in appPages still shows the placeholder.
const pageElements = {
  status: <AccountStatus />,
  rooms: <Rooms />,
  public: <PublicDashboard />,
  'contact-requests': <ContactRequests />,
  review: <ReviewPlatform />,
  account: <MyAccount />,
  'admin/verifications': <AdminVerifications />,
  'admin/users': <AdminUsers />,
  'admin/reports': <AdminReports />,
  'admin/reviews': <AdminReviews />,
  'admin/news': <AdminNews />,
}

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="about" element={<About />} />
        <Route path="vision" element={<Vision />} />
        <Route path="news" element={<News />} />
        <Route path="news/:id" element={<NewsDetail />} />
        <Route path="developer" element={<Developer />} />
        <Route path="contact" element={<Contact />} />
        <Route path="privacy" element={<Privacy />} />
        <Route path="login" element={<Login />} />
        <Route path="register" element={<Register />} />
        <Route path="guardian-consent" element={<GuardianConsent />} />
        <Route path="forgot-password" element={<ForgotPassword />} />
        <Route path="reset-password" element={<ResetPassword />} />
        <Route path="reset-password/:token" element={<ResetPassword />} />
        <Route path="email-verified" element={<EmailVerified />} />
        {import.meta.env.DEV && <Route path="design" element={<Design />} />}

        <Route path="app" element={<RequireAuth />}>
          <Route index element={<AppHome />} />
          {appPages.map((p) => (
            <Route
              key={p.path}
              path={p.path}
              element={
                <RequireRole roles={p.roles} approvedOnly={p.approvedOnly}>
                  {pageElements[p.path] ?? <ComingSoon title={p.label} phase={p.phase} />}
                </RequireRole>
              }
            />
          ))}
          <Route path="rooms/:roomId" element={<RequireRole roles={['supervisor', 'student']} approvedOnly><RoomPage /></RequireRole>} />
          <Route path="rooms/:roomId/posts/new" element={<RequireRole roles={['student']} approvedOnly><NewPost /></RequireRole>} />
          <Route path="posts/:postId" element={<RequireRole roles={['supervisor', 'student']} approvedOnly><PostPage /></RequireRole>} />
          <Route path="public/:postId" element={<RequireRole roles={['supervisor', 'student', 'industry_expert']} approvedOnly><PublicPostPage /></RequireRole>} />
          <Route path="admin/verifications/:userId" element={<RequireRole roles={['admin']} approvedOnly><ReviewApplicant /></RequireRole>} />
          <Route path="posts/:postId/edit" element={<RequireRole roles={['student']} approvedOnly><EditPost /></RequireRole>} />
        </Route>

        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}
